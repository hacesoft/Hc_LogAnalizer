<?php
/** Regrese agregace, transakcí, přechodu inode a rotace záloh mimo Nextcloud.
 * Předpony: o objekt, a pole, s text, n číslo, h stream, b bool, m smíšený.
 * 2026-12-20 / 1.0.14: první verze; náhrada DB není integrační test DB serveru.
 */
declare(strict_types=1);

namespace OCP\DB\QueryBuilder {
    class IQueryBuilder { const PARAM_INT=1; const PARAM_STR=2; }
}
namespace OCP\App {
    class IAppManager {
        /** @return array Aktivní aplikace testu. */
        public function getEnabledApps() {return ['text'];}
    }
}
namespace OCP {
    class IConfig {
        public array $aApp=[]; public string $sCore='35.0.3.2',$sText='9.0.2';
        /** @param string $sDirectory Testovací datový adresář. */
        public function __construct(private string $sDirectory) {}
        /** @return mixed Testovací konfigurace. */
        public function getSystemValue($sKey,$mDefault=null) {return $sKey==='datadirectory'?$this->sDirectory:($sKey==='version'?$this->sCore:$mDefault);}
        /** @return string Testovací předvolba. */
        public function getAppValue($sApp,$sKey,$sDefault='') {return $sApp==='text' && $sKey==='installed_version'?$this->sText:($this->aApp[$sKey]??$sDefault);}
        /** @return void Simulovaný zápis předvolby. */
        public function setAppValue($sApp,$sKey,$sValue) {$this->aApp[$sKey]=$sValue;}
    }
    class IDBConnection {
        public array $aRows=[],$aBackup=[];
        public bool $bFailState=false;
        /** @return \QB Testovací builder. */
        public function getQueryBuilder() {return new \QB($this);}
        /** @return void Simulovaný začátek transakce. */
        public function beginTransaction() {$this->aBackup=$this->aRows;}
        /** @return void Simulovaný commit. */
        public function commit() {$this->aBackup=[];}
        /** @return void Simulovaný rollback. */
        public function rollBack() {$this->aRows=$this->aBackup;}
    }
}
namespace {
    use OCA\HcHclogmanager\Service\Statistics;
    use OCA\HcHclogmanager\Service\CleanupPolicy;
    require __DIR__.'/../src/lib/Service/Statistics.php';
    require __DIR__.'/../src/lib/Service/CleanupPolicy.php';

    final class Result {
        /** @param array $aRows Výsledek. */
        public function __construct(private array $aRows) {}
        /** @return array|false Další řádek. */
        public function fetchAssociative() {return array_shift($this->aRows)??false;}
        /** @return void Bez I/O. */
        public function closeCursor() {}
    }

    final class QB {
        private string $sTable='',$sType='';
        private array $aValues=[],$aWhere=[],$aColumns=[];
        /** @param \OCP\IDBConnection $oDb Testovací DB. */
        public function __construct(private \OCP\IDBConnection $oDb) {}
        /** @return self Testovací výraz. */
        public function expr() {return $this;}
        /** @return mixed Parametr bez převodu. */
        public function createNamedParameter($mValue,$nType=2) {return $mValue;}
        /** @return array Podmínka. */
        public function eq($sColumn,$mValue) {return ['eq',$sColumn,$mValue];}
        /** @return array Podmínka. */
        public function gte($sColumn,$mValue) {return ['gte',$sColumn,$mValue];}
        /** @return array Podmínka. */
        public function lte($sColumn,$mValue) {return ['lte',$sColumn,$mValue];}
        /** @return self Vybrané sloupce. */
        public function select(...$aCols) {$this->aColumns=$aCols;return $this;}
        /** @return self Tabulka. */
        public function from($sTable) {$this->sTable=$sTable;return $this;}
        /** @return self Podmínka. */
        public function where($aPredicate) {$this->aWhere=[$aPredicate];return $this;}
        /** @return self Podmínka. */
        public function andWhere($aPredicate) {$this->aWhere[]=$aPredicate;return $this;}
        /** @return self Řazení (testuje se podle klíče). */
        public function orderBy($sColumn,$sOrder) {return $this;}
        /** @return self Update. */
        public function update($sTable) {$this->sType='update';return $this->from($sTable);}
        /** @return self Insert. */
        public function insert($sTable) {$this->sType='insert';return $this->from($sTable);}
        /** @return self Hodnoty. */
        public function values($aValues) {$this->aValues=$aValues;return $this;}
        /** @return self Hodnota. */
        public function set($sKey,$mValue) {$this->aValues[$sKey]=$mValue;return $this;}
        /** @return self Hodnota. */
        public function setValue($sKey,$mValue) {return $this->set($sKey,$mValue);}
        /** @return array Odpovídající řádky. */
        private function matching() {
            $aRows=$this->oDb->aRows[$this->sTable]??[];
            return array_filter($aRows,function(array $aRow):bool{
                foreach($this->aWhere as [$sOp,$sKey,$mValue]) {
                    if ($sOp==='eq' && $aRow[$sKey]!=$mValue) return false;
                    if ($sOp==='gte' && $aRow[$sKey]<$mValue) return false;
                    if ($sOp==='lte' && $aRow[$sKey]>$mValue) return false;
                }
                return true;
            });
        }
        /** @return Result Simulovaný výsledek. */
        public function executeQuery() {return new Result(array_values($this->matching()));}
        /** @return int Počet změněných řádků. */
        public function executeStatement() {
            if ($this->sTable==='hc_hclog_stat_state' && $this->oDb->bFailState) throw new \RuntimeException('simulated DB failure');
            if ($this->sType==='insert') {
                $mKey=$this->aValues['day']??$this->aValues['id'];
                $aDefaults=$this->sTable==='hc_hclog_stat_day'?['l0'=>0,'l1'=>0,'l2'=>0,'l3'=>0,'l4'=>0,'note'=>null,'events'=>null]:[];
                $this->oDb->aRows[$this->sTable][$mKey]=$this->aValues+$aDefaults;
                return 1;
            }
            $aMatches=$this->matching();
            foreach($aMatches as $mKey=>$aRow) $this->oDb->aRows[$this->sTable][$mKey]=$this->aValues+$aRow;
            return count($aMatches);
        }
    }

    // -------------------------------------------------------------------
    /** Zkontroluje skutečnou podmínku i při vypnutých PHP assertions. @param bool $bCondition Podmínka. @param string $sLabel Test. @return void */
    function fnCheck(bool $bCondition,string $sLabel): void {if(!$bCondition) throw new \RuntimeException($sLabel);}

    // -------------------------------------------------------------------
    /** Vytvoří testovací logový řádek. @param string $sTime Čas. @param int $nLevel Úroveň. @param string $sApp Aplikace. @param string $sMessage Zpráva. @return string */
    function fnLine(string $sTime,int $nLevel,string $sApp='core',string $sMessage='test'): string {
        return json_encode(['time'=>$sTime,'level'=>$nLevel,'app'=>$sApp,'message'=>$sMessage],JSON_THROW_ON_ERROR)."\n";
    }

    $sDir=sys_get_temp_dir().'/hcstats-'.bin2hex(random_bytes(6));mkdir($sDir,0700);
    $sPath=$sDir.'/nextcloud.log';
    $oDb=new \OCP\IDBConnection();
    $oConfig=new \OCP\IConfig($sDir);
    $oStats=new Statistics($oDb,$oConfig,new \OCP\App\IAppManager());
    $oPolicy=new CleanupPolicy($oConfig);
    $sError=fnLine('2026-12-20T01:00:00+02:00',3);
    $sUpdate=fnLine('2026-12-20T08:00:00Z',1,'updater','\\OC\\Updater::appUpgrade: Updated <text> to 9.0.3');
    fnCheck(Statistics::parse($sError)['day']==='2026-12-19','UTC day');
    fnCheck(Statistics::parse($sUpdate)['event']==='App: text → 9.0.3','app update');
    fnCheck(Statistics::parse(fnLine('2026-12-20T08:00:00Z',0,'core','starting upgrade from 35.0.3.2 to 35.0.4.3'))['event']!==null,'core update');
    file_put_contents($sPath,$sError.$sError.$sUpdate."invalid\n");
    $oStats->locked(fn()=>$oStats->collect($sPath));
    $oStats->locked(fn()=>$oStats->collect($sPath));
    $aHistory=$oStats->history('2026-12-19','2026-12-20');
    fnCheck($aHistory['days']['2026-12-19']['counts'] === [0,0,0,2,0],'identical separate rows and repeat safe');
    fnCheck($aHistory['days']['2026-12-20']['events']===['App: text → 9.0.3'],'event persistence');
    fnCheck($aHistory['skipped']===1,'invalid count once');
    fnCheck($oStats->notificationSnapshot()['counts']===[0,1,0,2,0],'NTFY monotone count initial');
    $oStats->note('2026-12-20','Aktualizace systému');
    file_put_contents($sPath,$sUpdate,FILE_APPEND);
    $oDb->bFailState=true;
    try {$oStats->locked(fn()=>$oStats->collect($sPath));throw new \LogicException('expected rollback');}
    catch (\RuntimeException $oError) {fnCheck($oError->getMessage()==='simulated DB failure','DB failure');}
    $oDb->bFailState=false;
    $oStats->locked(fn()=>$oStats->collect($sPath));
    $aHistory=$oStats->history('2026-12-19','2026-12-20');
    fnCheck($aHistory['days']['2026-12-20']['counts'][1]===2,'rollback prevents double count');
    fnCheck($aHistory['days']['2026-12-20']['note']==='Aktualizace systému','note unaffected');
    fnCheck($oStats->notificationSnapshot()['counts']===[0,2,0,2,0],'NTFY transactional rollback');
    // Simulace přesně připravené výměny s jedním ponechaným záznamem.
    $sTemp=$sDir.'/new.log';$sRecovery=$sDir.'/original.log';
    file_put_contents($sTemp,$sUpdate);
    $hIn=fopen($sPath,'rb');$hOut=fopen($sTemp,'r+b');
    $oStats->locked(fn()=>$oStats->prepareReplacement($sPath,$hIn,fstat($hIn),$hOut,fstat($hOut),$sRecovery));
    fclose($hIn);fclose($hOut);rename($sPath,$sRecovery);rename($sTemp,$sPath);
    file_put_contents($sPath,$sError,FILE_APPEND);
    $oStats->locked(fn()=>$oStats->collect($sPath));
    $aHistory=$oStats->history('2026-12-19','2026-12-20');
    fnCheck($aHistory['days']['2026-12-20']['counts'][1]===2,'retained row not counted again');
    fnCheck($aHistory['days']['2026-12-19']['counts'][3]===3,'new append counted after cleanup');
    file_put_contents($sRecovery,$sError,FILE_APPEND);
    $oStats->locked(fn()=>$oStats->collect($sPath));
    $oStats->locked(fn()=>$oStats->collect($sPath));
    fnCheck($oStats->history('2026-12-19','2026-12-20')['days']['2026-12-19']['counts'][3]===4,'late recovery append once');
    // Standardní rotace, včetně dosud nepřečteného konce.
    file_put_contents($sPath,$sError,FILE_APPEND);
    rename($sPath,$sPath.'.1');file_put_contents($sPath,$sUpdate);
    $oStats->locked(fn()=>$oStats->collect($sPath));
    $aHistory=$oStats->history('2026-12-19','2026-12-20');
    fnCheck($aHistory['days']['2026-12-19']['counts'][3]===5 && $aHistory['days']['2026-12-20']['counts'][1]===3,'rotation with unread tail');
    // Neúplný řádek nesmí být počítán, dokud nepřijde konec.
    file_put_contents($sPath,substr($sError,0,-1),FILE_APPEND);
    $oStats->locked(fn()=>$oStats->collect($sPath));
    file_put_contents($sPath,"\n",FILE_APPEND);
    $oStats->locked(fn()=>$oStats->collect($sPath));
    fnCheck($oStats->history('2026-12-19','2026-12-20')['days']['2026-12-19']['counts'][3]===6,'partial line completed');
    fnCheck($oStats->notificationSnapshot()['counts']===[0,3,0,6,0],'NTFY counts survive cleanup, late recovery and rotation without duplicates');
    // Pozorovaná verze se uloží k okamžiku zjištění, nikoli odhadnutému času instalace.
    $oConfig->sCore='35.0.4.3'; $oConfig->sText='9.0.3';
    $oStats->locked(fn()=>$oStats->collect($sPath));
    $sToday=gmdate('Y-m-d');
    $aEvents=$oStats->history($sToday,$sToday)['days'][$sToday]['events'];
    fnCheck(in_array('Observed version: Nextcloud: 35.0.3.2 → 35.0.4.3',$aEvents,true) && in_array('Observed version: text: 9.0.2 → 9.0.3',$aEvents,true),'observed versions');
    // Zálohy: 6 spravovaných, 1 neúspěšný bez značky. Starší neúspěšný nedotčen.
    fnCheck($oPolicy->get()===['backup'=>true,'limit'=>5],'default policy');
    $oPolicy->save(false,5);
    for($nIndex=0;$nIndex<7;$nIndex++) {
        $sSub=$sDir.'/.hc-clean-'.str_pad((string)$nIndex,24,'0',STR_PAD_LEFT);mkdir($sSub,0700);
        file_put_contents($sSub.'/removed.log','backup');
        file_put_contents($sSub.'/manifest.json',json_encode(['managed'=>true,'log'=>'nextcloud.log']));
        if($nIndex<6) file_put_contents($sSub.'/complete.json',json_encode(['completed'=>time()-100+$nIndex]));
    }
    $aRetained=$oPolicy->maintain($sPath);
    fnCheck($aRetained['pruned']===1 && $aRetained['backups']===5,'limit 5 backups');
    fnCheck(is_file($sDir.'/.hc-clean-'.str_repeat('0',23).'6/removed.log'),'interrupted backup preserved');
    // Úspěšný a nezměněný původní snímek po ochranné lhůtě smí zmizet, změněný nikoli.
    foreach ([8,9] as $nIndex) {
        $sSub=$sDir.'/.hc-clean-'.str_pad((string)$nIndex,24,'0',STR_PAD_LEFT);mkdir($sSub,0700);
        $sOriginal=$sSub.'/original.log';file_put_contents($sOriginal,'original');
        $aStat=lstat($sOriginal);
        file_put_contents($sSub.'/manifest.json',json_encode(['managed'=>true,'log'=>'nextcloud.log','inode'=>$aStat['ino'],'device'=>$aStat['dev'],'snapshotBytes'=>$aStat['size'],'mtime'=>$aStat['mtime'],'digest'=>hash_file('sha256',$sOriginal)]));
        file_put_contents($sSub.'/complete.json',json_encode(['completed'=>time()-90000]));
        if($nIndex===9) file_put_contents($sOriginal,'late',FILE_APPEND);
    }
    $aRetained=$oPolicy->maintain($sPath);
    fnCheck($aRetained['recoveryPruned']===1,'old clean recovery removed');
    fnCheck(is_file($sDir.'/.hc-clean-'.str_repeat('0',23).'9/original.log'),'changed recovery preserved');
    echo "PASS: statistics UTC, repeated and identical rows, notes, automatic events, observed versions, rollback, replacement, late recovery, rotation, partial line, managed backup retention and recovery protection\n";
}
