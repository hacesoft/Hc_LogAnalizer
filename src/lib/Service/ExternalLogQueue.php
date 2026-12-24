<?php
/**
 * Šifrovaná transakční fronta, společný kurzor s historií. Bez automatického zahazování.
 * Předpony: a pole, s text, n číslo, o objekt, b bool.
 * 2026-12-23 / 1.2.0: první verze.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Service;

use OCP\IDBConnection;
use OCP\IConfig;
use OCP\Security\ICrypto;
use OCP\DB\QueryBuilder\IQueryBuilder;

final class ExternalLogQueue {
    private const APP='hc_hclogmanager';
    private const PROFILE='external_log_profile';
    private const QUEUE='hc_hclog_fwd_queue';
    private const META='hc_hclog_fwd_meta';
    public const MAX_BYTES=134217728;
    public const MAX_COUNT=50000;

    // -------------------------------------------------------------------
    /** Inicializuje DB, konfiguraci a nativní šifrování. @param IDBConnection $oDb DB. @param IConfig $oConfig Config. @param ICrypto $oCrypto Šifrování. */
    public function __construct(private IDBConnection $oDb,private IConfig $oConfig,private ICrypto $oCrypto) {}


    // -------------------------------------------------------------------
    /** Načte jediný globální profil. @return array Nastavení a šifrovaná hlavička. */
    public function profile(): array {
        $sRaw=$this->oConfig->getAppValue(self::APP,self::PROFILE,'');
        if ($sRaw==='') return ['settings'=>ForwardSettings::defaults(),'secret'=>''];
        $aProfile=json_decode($sRaw,true,32,JSON_THROW_ON_ERROR);
        return ['settings'=>ForwardSettings::validate($aProfile['settings']),'secret'=>(string)($aProfile['secret']??'')];
    }


    // -------------------------------------------------------------------
    /** Uloží ověřený profil pod společným zámkem. @param array $aProfile Nastavení a šifra. @return void */
    public function writeProfile(array $aProfile): void {
        $this->oConfig->setAppValue(self::APP,self::PROFILE,json_encode($aProfile,JSON_THROW_ON_ERROR));
    }


    // -------------------------------------------------------------------
    /** Rozšifruje tajemství pouze pro transport. @param string $sCipher Šifra. @return string */
    public function decrypt(string $sCipher): string {
        return $sCipher===''?'':$this->oCrypto->decrypt($sCipher);
    }


    // -------------------------------------------------------------------
    /** Zašifruje tajemství. @param string $sSecret Hodnota. @return string */
    public function encrypt(string $sSecret): string {
        return $sSecret===''?'':$this->oCrypto->encrypt($sSecret);
    }


    // -------------------------------------------------------------------
    /** Načte trvalý stav fronty. @return array Stav. */
    public function meta(): array {
        $oQ=$this->oDb->getQueryBuilder();
        $oR=$oQ->select('payload')->from(self::META)->where($oQ->expr()->eq('id',$oQ->createNamedParameter(1,IQueryBuilder::PARAM_INT)))->executeQuery();
        try {$aRow=$oR->fetchAssociative();} finally {$oR->closeCursor();}
        return $aRow?json_decode($aRow['payload'],true,16,JSON_THROW_ON_ERROR):[
            'next'=>1,'pending'=>0,'bytes'=>0,'sent'=>0,'skipped'=>0,'discarded'=>0,'gap'=>false,'blocked'=>false,
            'lastSent'=>0,'lastTest'=>0,'retryAt'=>0,'failures'=>0,'lastResult'=>'ready'];
    }


    // -------------------------------------------------------------------
    /** Zapíše stav v transakci volajícího pod zámkem. @param array $aMeta Stav. @return void */
    public function writeMeta(array $aMeta): void {
        $oQ=$this->oDb->getQueryBuilder();
        $oR=$oQ->select('id')->from(self::META)->where($oQ->expr()->eq('id',$oQ->createNamedParameter(1,IQueryBuilder::PARAM_INT)))->executeQuery();
        try {$bExists=(bool)$oR->fetchAssociative();} finally {$oR->closeCursor();}
        $oQ=$this->oDb->getQueryBuilder();$sPayload=json_encode($aMeta,JSON_THROW_ON_ERROR);
        if ($bExists) $oQ->update(self::META)->set('payload',$oQ->createNamedParameter($sPayload))->where($oQ->expr()->eq('id',$oQ->createNamedParameter(1,IQueryBuilder::PARAM_INT)))->executeStatement();
        else $oQ->insert(self::META)->values(['id'=>$oQ->createNamedParameter(1,IQueryBuilder::PARAM_INT),'payload'=>$oQ->createNamedParameter($sPayload)])->executeStatement();
    }


    // -------------------------------------------------------------------
    /** Inicializuje sběr v právě otevřené statistické transakci. @return array|null Vypnutý profil neukládá data. */
    public function beginCapture(): ?array {
        $aSettings=$this->profile()['settings'];
        if (!$aSettings['enabled']) return null;
        $aMeta=$this->meta();$aMeta['blocked']=false;
        return ['settings'=>$aSettings,'meta'=>$aMeta];
    }


    // -------------------------------------------------------------------
    /**
     * Uloží každý vybraný fyzický řádek přesně jednou v téže transakci jako kurzor.
     * Při plné frontě volající nesmí posunout kurzor za tuto zprávu.
     * @param array $aCapture Snímek a stav.
     * @param string $sLine Původní řádek.
     * @param bool $bOversize Překročení omezení čtečky.
     * @return bool Zpracováno nebo bezpečně odloženo.
     */
    public function capture(array &$aCapture,string $sLine,bool $bOversize): bool {
        if ($bOversize) {++$aCapture['meta']['skipped'];return true;}
        $sRaw=rtrim($sLine,"\r\n");
        try {$aRecord=ExternalLogTransport::record($sRaw);}
        catch (\Exception) {++$aCapture['meta']['skipped'];return true;}
        if (!ForwardSettings::matches($aCapture['settings'],$aRecord)) return true;
        $sCipher=$this->oCrypto->encrypt($sRaw);
        $nBytes=strlen($sCipher);
        if ($aCapture['meta']['pending']>=self::MAX_COUNT || $aCapture['meta']['bytes']+$nBytes>self::MAX_BYTES) {
            $aCapture['meta']['blocked']=true;return false;
        }
        $oQ=$this->oDb->getQueryBuilder();
        $oQ->insert(self::QUEUE)->values([
            'id'=>$oQ->createNamedParameter($aCapture['meta']['next'],IQueryBuilder::PARAM_INT),
            'event_id'=>$oQ->createNamedParameter(bin2hex(random_bytes(16))),
            'payload'=>$oQ->createNamedParameter($sCipher),
            'bytes'=>$oQ->createNamedParameter($nBytes,IQueryBuilder::PARAM_INT),
        ])->executeStatement();
        ++$aCapture['meta']['next'];++$aCapture['meta']['pending'];$aCapture['meta']['bytes']+=$nBytes;
        return true;
    }


    // -------------------------------------------------------------------
    /** Vrátí pouze první čekající řádek, nikdy do UI. @return array|null */
    public function first(): ?array {
        $oQ=$this->oDb->getQueryBuilder();
        $oR=$oQ->select('*')->from(self::QUEUE)->orderBy('id','ASC')->setMaxResults(1)->executeQuery();
        try {return $oR->fetchAssociative()?:null;} finally {$oR->closeCursor();}
    }


    // -------------------------------------------------------------------
    /** Potvrdí zápis/HTTP přijetí a odstraní řádek v jedné transakci. @param array $aRow Řádek. @param array $aMeta Stav. @param string $sResult Výsledek. @param int $nNow Čas. @return void */
    public function acknowledge(array $aRow,array $aMeta,string $sResult,int $nNow): void {
        $this->oDb->beginTransaction();
        try {
            $oQ=$this->oDb->getQueryBuilder();
            if ($oQ->delete(self::QUEUE)->where($oQ->expr()->eq('id',$oQ->createNamedParameter((int)$aRow['id'],IQueryBuilder::PARAM_INT)))->executeStatement()!==1)
                throw new \RuntimeException('External logging unavailable.');
            --$aMeta['pending'];$aMeta['bytes']-=(int)$aRow['bytes'];++$aMeta['sent'];
            $aMeta['lastSent']=$nNow;$aMeta['lastResult']=$sResult;$aMeta['failures']=0;$aMeta['retryAt']=0;
            $this->writeMeta($aMeta);$this->oDb->commit();
        } catch (\Throwable $oError) {$this->oDb->rollBack();throw $oError;}
    }


    // -------------------------------------------------------------------
    /** Výslovné odstranění čekajících kopií; nikdy zdrojových logů. @param array $aMeta Stav. @return void */
    public function purge(array $aMeta): void {
        $this->oDb->beginTransaction();
        try {
            $this->oDb->getQueryBuilder()->delete(self::QUEUE)->executeStatement();
            $aMeta['discarded']+=$aMeta['pending'];$aMeta['pending']=0;$aMeta['bytes']=0;$aMeta['blocked']=false;
            $aMeta['retryAt']=0;$aMeta['failures']=0;$aMeta['lastResult']='ready';
            $this->writeMeta($aMeta);$this->oDb->commit();
        } catch (\Throwable $oError) {$this->oDb->rollBack();throw $oError;}
    }
}
