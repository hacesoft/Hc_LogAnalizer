<?php
/**
 * Denní historie nezávislá na obsahu logu; transakční kurzor a bezpečný přechod při čištění.
 * Předpony: a pole, s text, n číslo, b bool, h stream, o objekt, fn funkce.
 * 2026-12-20 / 1.0.14: agregace UTC, poznámky, rozpoznané aktualizace a pozorované změny verzí.
 * 2026-12-21 / 1.0.18: transakční monotónní čítače pro anonymní notifikace.
 * 2026-12-23 / 1.2.0: šifrovaná fronta detailních záznamů, společný transakční kurzor.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Service;

use OCP\IDBConnection;
use OCP\IConfig;
use OCP\App\IAppManager;

final class Statistics {
    private const DAY = 'hc_hclog_stat_day';
    private const STATE = 'hc_hclog_stat_state';
    private const LIMIT = 67108864;
    private const LINE = 1048576;

    // -------------------------------------------------------------------
    /** @param IDBConnection $oDb Databáze Nextcloudu. @param IConfig $oConfig Konfigurace serveru. @param IAppManager $oApps Aktivní aplikace. @param ExternalLogQueue $oForward Externí fronta. */
    public function __construct(private IDBConnection $oDb, private IConfig $oConfig, private IAppManager $oApps, private ExternalLogQueue $oForward) {}

    // -------------------------------------------------------------------
    /** Vrátí pouze serverem konfigurovanou cestu. @return string */
    public function path(): string {
        if ($this->oConfig->getSystemValue('log_type','file') !== 'file') throw new \RuntimeException('File logging is required.');
        return (string)$this->oConfig->getSystemValue('logfile', rtrim((string)$this->oConfig->getSystemValue('datadirectory',''),'/').'/nextcloud.log');
    }

    // -------------------------------------------------------------------
    /** Serializuje cron, ruční sběr, poznámky a čištění nezávisle na inode logu. @param callable $fnWork Operace. @return mixed */
    public function locked(callable $fnWork): mixed {
        $sLock = rtrim((string)$this->oConfig->getSystemValue('datadirectory',''),'/').'/.hc-log-statistics.lock';
        if (is_link($sLock)) throw new \RuntimeException('Statistics unavailable.');
        $hLock = @fopen($sLock,'c+b');
        if (!$hLock) throw new \RuntimeException('Statistics unavailable.');
        try {
            @chmod($sLock,0600);
            if (!flock($hLock,LOCK_EX|LOCK_NB)) throw new \RuntimeException('Statistics collection already running.');
            return $fnWork();
        } finally { fclose($hLock); }
    }

    // -------------------------------------------------------------------
    /** Načte uložený kurzor. @return array Stav. */
    private function state(): array {
        $oQ = $this->oDb->getQueryBuilder();
        $oR = $oQ->select('payload')->from(self::STATE)->where($oQ->expr()->eq('id',$oQ->createNamedParameter(1,\OCP\DB\QueryBuilder\IQueryBuilder::PARAM_INT)))->executeQuery();
        try { $aRow = $oR->fetchAssociative(); }
        finally { $oR->closeCursor(); }
        return $aRow ? json_decode($aRow['payload'],true,16,JSON_THROW_ON_ERROR) : [];
    }

    // -------------------------------------------------------------------
    /** Uloží stav v probíhající transakci. @param array $aState Stav. @return void */
    private function saveState(array $aState): void {
        $sPayload = json_encode($aState,JSON_THROW_ON_ERROR);
        $oQ = $this->oDb->getQueryBuilder();
        if ($this->state()) {
            $oQ->update(self::STATE)->set('payload',$oQ->createNamedParameter($sPayload))->where($oQ->expr()->eq('id',$oQ->createNamedParameter(1,\OCP\DB\QueryBuilder\IQueryBuilder::PARAM_INT)))->executeStatement();
        } else {
            $oQ->insert(self::STATE)->values(['id'=>$oQ->createNamedParameter(1,\OCP\DB\QueryBuilder\IQueryBuilder::PARAM_INT),'payload'=>$oQ->createNamedParameter($sPayload)])->executeStatement();
        }
    }

    // -------------------------------------------------------------------
    /** Čte maximálně 256 bajtů před kurzorem pro detekci přepsání. @param resource $hFile Stream. @param int $nOffset Pozice. @return string */
    private static function anchor($hFile,int $nOffset): string {
        $nLength = min(256,$nOffset);
        if (fseek($hFile,$nOffset-$nLength)!==0) throw new \RuntimeException('Log changed. Refresh the list.');
        $sBytes = $nLength ? fread($hFile,$nLength) : '';
        if ($sBytes===false || strlen($sBytes)!==$nLength) throw new \RuntimeException('Log changed. Refresh the list.');
        return hash('sha256',$sBytes);
    }

    // -------------------------------------------------------------------
    /**
     * Vrátí identitu souboru podle zařízení a inode.
     * @param array $aStat Metadata funkce fstat.
     * @return string Identita zařízení a inode.
     */
    private static function identity(array $aStat): string { return $aStat['dev'].':'.$aStat['ino']; }

    // -------------------------------------------------------------------
    /** Rozpozná pouze explicitní události; nevytváří domněnky z počtů. @param array $aRow JSON záznam. @return string|null */
    public static function event(array $aRow): ?string {
        $sMessage = $aRow['message'] ?? '';
        if (!is_string($sMessage)) return null;
        if (($aRow['app'] ?? '')==='updater' && preg_match('~(?:^|\\\\)OC\\\\Updater::appUpgrade: Updated <([a-zA-Z0-9_.-]{1,80})> to ([0-9][a-zA-Z0-9_.+-]{0,40})\s*$~',$sMessage,$aMatch)) return 'App: '.$aMatch[1].' → '.$aMatch[2];
        if (in_array($aRow['app'] ?? '', ['core','updater'],true) && preg_match('~^starting upgrade from ([0-9.]{1,30}) to ([0-9.]{1,30})\s*$~i',$sMessage,$aMatch)) return 'Nextcloud: '.$aMatch[1].' → '.$aMatch[2].' (start)';
        if (in_array($aRow['app'] ?? '', ['core','updater'],true) && preg_match('~^maintenance mode (enabled|disabled)\.?$~i',$sMessage,$aMatch)) return 'Maintenance: '.strtolower($aMatch[1]);
        return null;
    }

    // -------------------------------------------------------------------
    /** Rozřadí platný záznam do UTC dne a úrovně. @param string $sLine Řádek. @return array|null */
    public static function parse(string $sLine): ?array {
        $aRow = json_decode($sLine,true,128,JSON_INVALID_UTF8_SUBSTITUTE);
        if (!is_array($aRow) || !is_int($aRow['level'] ?? null) || $aRow['level']<0 || $aRow['level']>4 || !is_string($aRow['time'] ?? null) || !preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:?\d{2})$/D',$aRow['time'])) return null;
        try {
            $oTime = new \DateTimeImmutable($aRow['time']);
            $aErrors = \DateTimeImmutable::getLastErrors();
            if ($aErrors && ($aErrors['warning_count'] || $aErrors['error_count'])) return null;
        } catch (\Exception) { return null; }
        return ['day'=>$oTime->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d'),'level'=>$aRow['level'],'event'=>self::event($aRow)];
    }

    // -------------------------------------------------------------------
    /** Načte jednotlivý den. @param string $sDay Datum. @return array|null */
    private function day(string $sDay): ?array {
        $oQ=$this->oDb->getQueryBuilder();
        $oR=$oQ->select('*')->from(self::DAY)->where($oQ->expr()->eq('day',$oQ->createNamedParameter($sDay)))->executeQuery();
        try { return $oR->fetchAssociative() ?: null; } finally { $oR->closeCursor(); }
    }

    // -------------------------------------------------------------------
    /** Zapíše změny dne; volající drží zámek. @param string $sDay Datum. @param array $aValues Sloupce. @return void */
    private function writeDay(string $sDay,array $aValues): void {
        $oQ=$this->oDb->getQueryBuilder();
        if ($this->day($sDay)===null) {
            $aValues['day']=$sDay;
            $oQ->insert(self::DAY);
            foreach ($aValues as $sKey=>$oValue) $oQ->setValue($sKey,$oQ->createNamedParameter($oValue,is_int($oValue)?\OCP\DB\QueryBuilder\IQueryBuilder::PARAM_INT:\OCP\DB\QueryBuilder\IQueryBuilder::PARAM_STR));
        } else {
            $oQ->update(self::DAY)->where($oQ->expr()->eq('day',$oQ->createNamedParameter($sDay)));
            foreach ($aValues as $sKey=>$oValue) $oQ->set($sKey,$oQ->createNamedParameter($oValue,is_int($oValue)?\OCP\DB\QueryBuilder\IQueryBuilder::PARAM_INT:\OCP\DB\QueryBuilder\IQueryBuilder::PARAM_STR));
        }
        $oQ->executeStatement();
    }

    // -------------------------------------------------------------------
    /** Zpracuje omezený snímek streamu. Kurzor a agregace se zapisují společně. @param resource $hFile Stream. @param array $aStat Metadata. @param array $aCursor Předchozí pozice. @param array $aState Stav. @param array|null $aCapture Stav externí fronty. @return array Nový kurzor. */
    private function scan($hFile,array $aStat,array $aCursor,array &$aState,?array &$aCapture): array {
        $nOffset=(int)($aCursor['offset'] ?? 0);
        if ($nOffset>$aStat['size'] || ($nOffset && self::anchor($hFile,$nOffset)!==($aCursor['anchor'] ?? ''))) {
            $nOffset=0; $aCursor=[]; $aState['gap']=true; $aState['gapAt']=time(); $aState['notificationEpoch']=(int)($aState['notificationEpoch'] ?? 0)+1;
        }
        $sStartAnchor=self::anchor($hFile,$nOffset);
        $nStart=$nOffset;
        $nEnd=min($aStat['size'],$nOffset+self::LIMIT);
        $aChanges=[]; $nSkipped=0;
        $bDiscard=(bool)($aCursor['discard'] ?? false);
        $sLine='';
        while (ftell($hFile)<$nEnd) {
            $sPart=fgets($hFile,min(65537,$nEnd-ftell($hFile)+1));
            if ($sPart===false || $sPart==='') throw new \RuntimeException('Log changed. Refresh the list.');
            if (!$bDiscard) {
                $sLine.=$sPart;
                if (strlen($sLine)>self::LINE) { $sLine=''; $bDiscard=true; }
            }
            if (!str_ends_with($sPart,"\n")) {
                if ($bDiscard) $nOffset=ftell($hFile);
                continue;
            }
            // Plná fronta nesmí posunout kurzor za čekající skutečný řádek.
            if ($aCapture!==null && !$this->oForward->capture($aCapture,$sLine,$bDiscard)) break;
            $aParsed=$bDiscard?null:self::parse($sLine);
            if ($aParsed===null) ++$nSkipped;
            else {
                $sDay=$aParsed['day'];
                $aChanges[$sDay] ??= ['counts'=>[0,0,0,0,0],'events'=>[]];
                ++$aChanges[$sDay]['counts'][$aParsed['level']];
                if ($aParsed['event']!==null) $aChanges[$sDay]['events'][$aParsed['event']]=true;
            }
            $nOffset=ftell($hFile); $sLine=''; $bDiscard=false;
        }
        $sAnchor=self::anchor($hFile,$nOffset);
        if (self::anchor($hFile,$nStart)!==$sStartAnchor) throw new \RuntimeException('Log changed. Refresh the list.');
        foreach ($aChanges as $sDay=>$aChange) {
            $aOld=$this->day($sDay) ?? [];
            $aValues=[];
            for ($nLevel=0;$nLevel<5;++$nLevel) {
                $nCount=$aChange['counts'][$nLevel];
                $aValues['l'.$nLevel]=(int)($aOld['l'.$nLevel] ?? 0)+$nCount;
                $aState['notificationCounts'][$nLevel]=(int)($aState['notificationCounts'][$nLevel] ?? 0)+$nCount;
            }
            $aEvents=json_decode($aOld['events'] ?? '[]',true,16,JSON_THROW_ON_ERROR);
            $aValues['events']=json_encode(array_slice(array_values(array_unique(array_merge($aEvents,array_keys($aChange['events'])))),0,100),JSON_THROW_ON_ERROR);
            $this->writeDay($sDay,$aValues);
        }
        $aState['skipped']=(int)($aState['skipped'] ?? 0)+$nSkipped;
        return ['id'=>self::identity($aStat),'offset'=>$nOffset,'anchor'=>$sAnchor,'discard'=>$bDiscard];
    }

    // -------------------------------------------------------------------
    /** Porovná dvě pozorované verze. Neurčuje čas skutečné instalace; první běh jen stanoví základ.
     * @param array $aState Stav sběru. @return void Změny zapisuje v téže transakci.
     */
    private function observeVersions(array &$aState): void {
        $aCurrent=[];
        $sCore=(string)$this->oConfig->getSystemValue('version','');
        if (preg_match('/^[0-9][a-zA-Z0-9_.+-]{0,40}$/D',$sCore)) $aCurrent['@core']=$sCore;
        foreach ($this->oApps->getEnabledApps() as $sApp) {
            if (!is_string($sApp) || !preg_match('/^[a-zA-Z0-9_.-]{1,80}$/D',$sApp)) continue;
            $sVersion=$this->oConfig->getAppValue($sApp,'installed_version','');
            if (preg_match('/^[0-9][a-zA-Z0-9_.+-]{0,40}$/D',$sVersion)) $aCurrent[$sApp]=$sVersion;
        }
        $aChanged=[];
        foreach ($aCurrent as $sApp=>$sVersion) {
            $sOld=$aState['versions'][$sApp] ?? null;
            if ($sOld!==null && $sOld!==$sVersion) {
                $aChanged[]='Observed version: '.($sApp==='@core'?'Nextcloud':$sApp).': '.$sOld.' → '.$sVersion;
            }
        }
        $aState['versions']=$aCurrent;
        if ($aChanged) {
            $sDay=gmdate('Y-m-d');
            $aDay=$this->day($sDay) ?? [];
            $aEvents=json_decode($aDay['events'] ?? '[]',true,16,JSON_THROW_ON_ERROR);
            $this->writeDay($sDay,['events'=>json_encode(array_slice(array_values(array_unique(array_merge($aEvents,$aChanged))),0,100),JSON_THROW_ON_ERROR)]);
        }
    }

    
    // -------------------------------------------------------------------
    /** Sběr již pod zámkem. Znovu použije kurzor cílového inode po vlastním čištění. @param string $sPath Log. @param resource|null $hExisting Zamčený snímek při čištění. @param array|null $aExisting Metadata snímku. @return array Stav. */
    public function collect(string $sPath,$hExisting=null,?array $aExisting=null): array {
        if (!str_starts_with($sPath,'/') || is_link($sPath) || !is_file($sPath)) throw new \RuntimeException('Log file is unavailable.');
        $hFile=$hExisting ?? @fopen($sPath,'rb');
        if (!$hFile) throw new \RuntimeException('Log file is unavailable.');
        try {
            $aStat=$aExisting ?? fstat($hFile);
            if (!$aStat || ($aStat['mode'] & 0170000)!==0100000) throw new \RuntimeException('Log file is unavailable.');
            $this->oDb->beginTransaction();
            try {
                $aState=$this->state();
                $aCapture=$this->oForward->beginCapture();
                $nEpochBefore=(int)($aState['notificationEpoch']??0);
                $bWaitOld=false;
                $nOldRemaining=0;
                $aState['notificationCounts'] ??= [0,0,0,0,0];
                $aState['notificationEpoch'] ??= 0;
                $aCursor=$aState['cursor'] ?? [];
                $aPending=$aState['pending'] ?? [];
                if (($aState['path'] ?? hash('sha256',$sPath))!==hash('sha256',$sPath)) {
                    $aState['gap']=true; $aState['gapAt']=time(); $aState['notificationEpoch']=(int)($aState['notificationEpoch'] ?? 0)+1; $aCursor=[]; $aPending=[]; $aState['recoveries']=[];
                }
                $sId=self::identity($aStat);
                // Pozdní zápisy do původních otevřených inode z vlastního čištění.
                foreach (($aState['recoveries'] ?? []) as $sOld=>$aOldCursor) {
                    if (!is_file($sOld) || is_link($sOld) || is_link(dirname($sOld))) {
                        unset($aState['recoveries'][$sOld]); continue;
                    }
                    $hOld=@fopen($sOld,'rb');
                    if (!$hOld) continue;
                    try {
                        $aOld=fstat($hOld);
                        if (!$aOld || self::identity($aOld)!==$aOldCursor['id']) {
                            $aState['gap']=true; $aState['gapAt']=time(); $aState['notificationEpoch']=(int)($aState['notificationEpoch'] ?? 0)+1; unset($aState['recoveries'][$sOld]); continue;
                        }
                        if (self::identity($aOld)===$sId) { unset($aState['recoveries'][$sOld]); continue; }
                        if ($aOld['size']!==$aOldCursor['offset']) $aState['recoveries'][$sOld]=$this->scan($hOld,$aOld,$aOldCursor,$aState,$aCapture);
                    } finally { fclose($hOld); }
                }
                if (($aCursor['id'] ?? $sId)!==$sId) {
                    // Napřed dokončí starý inode, pokud je stále dostupný v rotaci nebo obnově.
                    $bFound=false;
                    foreach (array_filter([$aPending['recovery'] ?? null,$sPath.'.1',$sPath.'.0']) as $sOld) {
                        if (is_link($sOld) || !is_file($sOld)) continue;
                        $hOld=@fopen($sOld,'rb');
                        if (!$hOld) continue;
                        try {
                            $aOld=fstat($hOld);
                            if (!$aOld || self::identity($aOld)!==$aCursor['id']) continue;
                            $aOldCursor=$this->scan($hOld,$aOld,$aCursor,$aState,$aCapture);
                            if ($aCapture!==null && $aOldCursor['offset']<$aOld['size']
                                && ($aCapture['meta']['blocked'] || $aOldCursor['offset']>($aCursor['offset']??0))) {
                                // Dříve než přejdeme na nový inode, uchováme pozici doháněné rotace.
                                $aState['cursor']=$aOldCursor;
                                $nOldRemaining=$aOld['size']-$aOldCursor['offset'];
                                $bWaitOld=true;$bFound=true;break;
                            }
                            if ($sOld===($aPending['recovery'] ?? null)) {
                                // Uchová kurzor i po návratu z čištění, dokud soubor existuje.
                                $aState['recoveries'][$sOld]=$aOldCursor;
                            } elseif ($aOldCursor['offset']<$aOld['size']) { $aState['gap']=true; $aState['gapAt']=time(); $aState['notificationEpoch']=(int)($aState['notificationEpoch'] ?? 0)+1; }
                            $bFound=true; break;
                        } finally { fclose($hOld); }
                    }
                    if (!$bFound) { $aState['gap']=true; $aState['gapAt']=time(); $aState['notificationEpoch']=(int)($aState['notificationEpoch'] ?? 0)+1; }
                    if (!$bWaitOld) $aCursor=($aPending['cursor']['id'] ?? '')===$sId ? $aPending['cursor'] : [];
                }
                if (!$bWaitOld) {
                    $aState['cursor']=$this->scan($hFile,$aStat,$aCursor,$aState,$aCapture);
                    unset($aState['pending']);
                }
                if ($aCapture!==null) {
                    if ((int)$aState['notificationEpoch']!==$nEpochBefore) $aCapture['meta']['gap']=true;
                    $this->oForward->writeMeta($aCapture['meta']);
                }
                $aState['path']=hash('sha256',$sPath);
                $aState['updated']=time();
                $aState['started'] ??= time();
                $aState['remaining']=$bWaitOld?$nOldRemaining+$aStat['size']:max(0,$aStat['size']-$aState['cursor']['offset']);
                if ($aCapture!==null && $aCapture['meta']['blocked']) $aState['remaining']=max(1,$aState['remaining']);
                $this->observeVersions($aState);
                $this->saveState($aState);
                $this->oDb->commit();
                return $aState;
            } catch (\Throwable $oError) { $this->oDb->rollBack(); throw $oError; }
        } finally { if ($hExisting===null) fclose($hFile); }
    }

    // -------------------------------------------------------------------
    /** Před přejmenováním uloží snímek i nový kurzor. @param string $sPath Log. @param resource $hIn Původní log. @param array $aBefore Metadata. @param resource $hOut Nový log. @param array $aTarget Metadata výstupu. @param string $sRecovery Cesta obnovy. @return void */
    public function prepareReplacement(string $sPath,$hIn,array $aBefore,$hOut,array $aTarget,string $sRecovery): void {
        $aState=$this->collect($sPath,$hIn,$aBefore);
        if ($aState['remaining']!==0) throw new \RuntimeException('Statistics collection incomplete.');
        $aState['pending']=['cursor'=>['id'=>self::identity($aTarget),'offset'=>$aTarget['size'],'anchor'=>self::anchor($hOut,$aTarget['size']),'discard'=>false],'recovery'=>$sRecovery];
        $this->oDb->beginTransaction();
        try { $this->saveState($aState); $this->oDb->commit(); }
        catch (\Throwable $oError) { $this->oDb->rollBack(); throw $oError; }
    }


    // -------------------------------------------------------------------
    /**
     * Vrátí výhradně agregované čítače ze stejné transakce jako kurzor.
     * @return array Čítače úrovní, generace mezery, čas a zbývající bajty.
     */
    public function notificationSnapshot(): array {
        $aState = $this->state();
        return [
            'counts' => $aState['notificationCounts'] ?? [0, 0, 0, 0, 0],
            'epoch' => (int)($aState['notificationEpoch'] ?? 0),
            'updated' => (int)($aState['updated'] ?? 0),
            'remaining' => (int)($aState['remaining'] ?? 0),
        ];
    }

    // -------------------------------------------------------------------
    /** Vrátí historii včetně poznámek a indikace možného výpadku. @param string $sFrom Začátek. @param string $sTo Konec. @return array */
    public function history(string $sFrom,string $sTo): array {
        if (!self::validDay($sFrom) || !self::validDay($sTo) || $sFrom>$sTo || strtotime($sTo.' UTC')-strtotime($sFrom.' UTC')>366*86400) throw new \InvalidArgumentException('Invalid filter.');
        $oQ=$this->oDb->getQueryBuilder();
        $oR=$oQ->select('*')->from(self::DAY)->where($oQ->expr()->gte('day',$oQ->createNamedParameter($sFrom)))->andWhere($oQ->expr()->lte('day',$oQ->createNamedParameter($sTo)))->orderBy('day','ASC')->executeQuery();
        $aDays=[];
        try {
            while ($aRow=$oR->fetchAssociative()) {
                $aDays[$aRow['day']]=['day'=>$aRow['day'],'counts'=>array_map('intval',[$aRow['l0'],$aRow['l1'],$aRow['l2'],$aRow['l3'],$aRow['l4']]),'note'=>$aRow['note'] ?? '','events'=>json_decode($aRow['events'] ?? '[]',true,16,JSON_THROW_ON_ERROR)];
            }
        } finally { $oR->closeCursor(); }
        $aState=$this->state();
        return ['days'=>$aDays,'updated'=>$aState['updated'] ?? null,'started'=>$aState['started'] ?? null,'gap'=>$aState['gap'] ?? false,'gapAt'=>$aState['gapAt'] ?? null,'skipped'=>$aState['skipped'] ?? 0,'remaining'=>$aState['remaining'] ?? 0];
    }

    // -------------------------------------------------------------------
    /** Ověří přesný kalendářní den. @param string $sDay Datum. @return bool */
    private static function validDay(string $sDay): bool {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/D',$sDay)===1 && checkdate((int)substr($sDay,5,2),(int)substr($sDay,8,2),(int)substr($sDay,0,4));
    }

    // -------------------------------------------------------------------
    /** Uloží nebo vymaže ruční poznámku nezávisle na automatických událostech. @param string $sDay Datum. @param string $sNote Text. @return void */
    public function note(string $sDay,string $sNote): void {
        if (!self::validDay($sDay) || strlen($sNote)>8000 || !preg_match('//u',$sNote) || mb_strlen($sNote)>2000) throw new \InvalidArgumentException('Invalid filter.');
        $this->locked(fn()=>$this->writeDay($sDay,['note'=>trim($sNote)]));
    }
}
