<?php
/** Regrese agregace, transakcí, přechodu inode a rotace záloh mimo Nextcloud.
 * Předpony: o objekt, a pole, s text, n číslo, h stream, b bool, m smíšený.
 * 2026-12-20 / 1.0.14: první verze; náhrada DB není integrační test DB serveru.
 * 2026-12-21 / 1.0.23: plány údržby, selektivní zálohy, revize, rezervace a kalendář.
 */
declare(strict_types=1);

namespace OCP\DB\QueryBuilder {
    class IQueryBuilder { const PARAM_INT=1; const PARAM_STR=2; }
}
namespace OCP\Security {
    class ICrypto {
        /** Simulace šifrování pro unit test (nikoli bezpečnostní implementace). */
        public function encrypt(string $sValue): string {return 'cipher:'.base64_encode($sValue);}
        /** Simulace dešifrování. */
        public function decrypt(string $sValue): string {return base64_decode(substr($sValue,7),true);}
    }
}
namespace OCP\Http\Client {
    class IClientService {
        public array $aPosts=[];public int $nCode=202;
        /** Test bez síťového provozu. */
        public function newClient() {return $this;}
        /** Zachytí odeslání. */
        public function post($sUrl,$aOptions) {$this->aPosts[]=[$sUrl,$aOptions];return $this;}
        /** Simuluje HTTP stav. */
        public function getStatusCode() {return $this->nCode;}
    }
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
    class IRequest {}
    class User {
        // -------------------------------------------------------------------
        /** Náhrada účtu. @param string $sUid ID. @param bool $bEnabled Aktivita. */
        public function __construct(private string $sUid, private bool $bEnabled=true) {}
        // -------------------------------------------------------------------
        /** Vrátí ID. @return string */
        public function getUID(): string {return $this->sUid;}
        // -------------------------------------------------------------------
        /** Vrátí aktivitu. @return bool */
        public function isEnabled(): bool {return $this->bEnabled;}
    }
    class IUserSession {
        // -------------------------------------------------------------------
        /** Testovací relace. @param User|null $oUser Účet. */
        public function __construct(public ?User $oUser) {}
        // -------------------------------------------------------------------
        /** Aktuální účet. @return User|null */
        public function getUser(): ?User {return $this->oUser;}
    }
    class IGroupManager {
        // -------------------------------------------------------------------
        /** Ověří správce. @param string $sUid ID. @return bool */
        public function isAdmin(string $sUid): bool {return $sUid==='admin';}
    }
    class IDBConnection {
        public array $aRows=[],$aBackup=[];
        public bool $bFailState=false, $bFailMaintenance=false;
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
namespace OCP\AppFramework {
    class Controller {
        // -------------------------------------------------------------------
        /** Konstruktor testovacího API. @param string $sApp ID. @param \OCP\IRequest $oRequest Požadavek. */
        public function __construct(string $sApp, \OCP\IRequest $oRequest) {}
    }
}
namespace OCP\AppFramework\Http {
    class DataResponse {
        public array $aHeaders=[];
        // -------------------------------------------------------------------
        /** Testovací odpověď. @param array $aData Data. @param int $nStatus Stav. */
        public function __construct(public array $aData,public int $nStatus=200) {}
        // -------------------------------------------------------------------
        /** Zachytí hlavičku. @param string $sName Název. @param string $sValue Hodnota. @return void */
        public function addHeader(string $sName,string $sValue): void {$this->aHeaders[$sName]=$sValue;}
    }
}
namespace OCP\AppFramework\Utility {
    class ITimeFactory {
        // -------------------------------------------------------------------
        /** Testovací čas. @param int $nNow Okamžik. */
        public function __construct(private int $nNow) {}
        // -------------------------------------------------------------------
        /** Vrátí čas. @return int */
        public function getTime(): int {return $this->nNow;}
    }
}
namespace OCA\HcHclogmanager\AppInfo {
    class Application { const APP_ID='hc_hclogmanager'; }
}
namespace {
    use OCA\HcHclogmanager\Service\Statistics;
    use OCA\HcHclogmanager\Service\CleanupPolicy;
    use OCA\HcHclogmanager\Service\ExternalLogQueue;
    use OCA\HcHclogmanager\Service\ExternalLogTransport;
    use OCA\HcHclogmanager\Service\ExternalLogForwarder;
    use OCA\HcHclogmanager\Service\ForwardSettings;
    require __DIR__.'/../src/lib/Service/ForwardSettings.php';
    require __DIR__.'/../src/lib/Service/ExternalLogTransport.php';
    require __DIR__.'/../src/lib/Service/ExternalLogQueue.php';
    require __DIR__.'/../src/lib/Service/ExternalLogForwarder.php';
    require __DIR__.'/../src/lib/Controller/ExternalLogController.php';
    require __DIR__.'/../src/lib/Service/Statistics.php';
    require __DIR__.'/../src/lib/Service/CleanupPolicy.php';
    require __DIR__.'/../src/lib/Service/LogReader.php';
    require __DIR__.'/../src/lib/Service/LogCleanup.php';
    require __DIR__.'/../src/lib/Service/MaintenanceSchedule.php';
    require __DIR__.'/../src/lib/Service/MaintenancePlans.php';
    require __DIR__.'/../src/lib/Controller/MaintenanceController.php';
    use OCA\HcHclogmanager\Service\MaintenanceSchedule;
    use OCA\HcHclogmanager\Service\MaintenancePlans;
    use OCA\HcHclogmanager\Service\LogCleanup;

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
        /** @return self Limit. */
        public function setMaxResults($nLimit) {return $this;}
        /** @return self Delete. */
        public function delete($sTable) {$this->sType='delete';return $this->from($sTable);}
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
            if ($this->sTable==='hc_hclog_maintenance' && $this->oDb->bFailMaintenance) throw new \RuntimeException('simulated reservation failure');
            if ($this->sType==='insert') {
                $mKey=$this->aValues['day']??$this->aValues['id'];
                $aDefaults=$this->sTable==='hc_hclog_stat_day'?['l0'=>0,'l1'=>0,'l2'=>0,'l3'=>0,'l4'=>0,'note'=>null,'events'=>null]:[];
                $this->oDb->aRows[$this->sTable][$mKey]=$this->aValues+$aDefaults;
                return 1;
            }
            $aMatches=$this->matching();
            foreach($aMatches as $mKey=>$aRow) {
                if ($this->sType==='delete') unset($this->oDb->aRows[$this->sTable][$mKey]);
                else $this->oDb->aRows[$this->sTable][$mKey]=$this->aValues+$aRow;
            }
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
    $oStats=new Statistics($oDb,$oConfig,new \OCP\App\IAppManager(),new ExternalLogQueue($oDb,$oConfig,new \OCP\Security\ICrypto()));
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
    // Plány používají jiný testovací log a prázdnou DB; nikdy skutečná data.
    $sPlanDir = sys_get_temp_dir().'/hc-plan-test-'.bin2hex(random_bytes(6)); mkdir($sPlanDir,0700);
    $sPlanPath = $sPlanDir.'/nextcloud.log';
    try {
        $oPlanDb = new \OCP\IDBConnection();
        $oPlanConfig = new \OCP\IConfig($sPlanDir);
        $oPlanStats = new Statistics($oPlanDb,$oPlanConfig,new \OCP\App\IAppManager(),new ExternalLogQueue($oPlanDb,$oPlanConfig,new \OCP\Security\ICrypto()));
        $oPlanPolicy = new CleanupPolicy($oPlanConfig);
        $oPlans = new MaintenancePlans($oPlanDb,$oPlanStats,$oPlanPolicy);
        $sInfoRecord = fnLine('2026-12-21T00:00:00Z',1);
        $sErrorRecord = fnLine('2026-12-21T00:00:00Z',3);
        $sUnclearRecord = "invalid\n";
        $sOriginal = $sInfoRecord.$sErrorRecord.$sUnclearRecord;
        file_put_contents($sPlanPath,$sOriginal);
        $nNow = strtotime('2026-12-21T00:00:00Z');
        $aValues = ['name'=>'Weekly info','enabled'=>true,'levels'=>[1],'action'=>'backup','frequency'=>'weekly','weekday'=>1,'time'=>'03:00','timezone'=>'Europe/Prague'];
        $aValues = MaintenanceSchedule::validate($aValues);
        $nDue = strtotime('2026-12-21T02:00:00Z');
        fnCheck(MaintenanceSchedule::next($aValues,$nNow)===$nDue,'local weekly term');
        fnCheck(MaintenanceSchedule::next($aValues,$nDue)===strtotime('2026-12-28T02:00:00Z'),'strict next term');
        $aDst = array_replace($aValues,['frequency'=>'daily','time'=>'02:30']);
        $nSpring=MaintenanceSchedule::next($aDst,strtotime('2027-03-28T00:00:00Z'));
        fnCheck($nSpring===strtotime('2027-03-28T01:30:00Z'),'DST skipped hour shifts forward');
        $nFall=MaintenanceSchedule::next($aDst,strtotime('2027-10-31T00:00:00Z')-3600);
        fnCheck(in_array($nFall,[strtotime('2027-10-31T00:30:00Z'),strtotime('2027-10-31T01:30:00Z')],true),'DST repeated hour one candidate');
        fnCheck(MaintenanceSchedule::next($aDst,$nFall)===strtotime('2027-11-01T01:30:00Z'),'no duplicate during DST fallback');
        foreach ([['levels'=>[]],['levels'=>['1']],['levels'=>[5]],['time'=>'24:00'],['timezone'=>'+02:00'],['action'=>'all'],['enabled'=>'true'],['weekday'=>0],['path'=>'/tmp/fake']] as $aBad)
            try { MaintenanceSchedule::validate(array_replace($aValues,$aBad)); fnCheck(false,'invalid plan accepted'); } catch (\InvalidArgumentException $oError) {}
        fnCheck($oPlans->get()['plans']===[],'installation has no automatic actions');
        $oSession = new \OCP\IUserSession(new \OCP\User('user'));
        $oController = new \OCA\HcHclogmanager\Controller\MaintenanceController(new \OCP\IRequest(),$oSession,new \OCP\IGroupManager(),$oPlans,new \OCP\AppFramework\Utility\ITimeFactory($nNow));
        fnCheck($oController->plans()->nStatus===403 && $oController->save('',0,$aValues,true)->nStatus===403 && $oController->remove('fake',1)->nStatus===403,'ordinary account cannot read or modify global maintenance');
        $oSession->oUser = new \OCP\User('admin',false);
        fnCheck($oController->save('',0,$aValues,true)->nStatus===403,'disabled admin cannot modify plans');
        $oSession->oUser = new \OCP\User('admin');
        fnCheck($oController->plans()->nStatus===200 && $oController->plans()->aHeaders['Cache-Control']==='no-store, private','admin read and no-store');
        fnCheck($oController->save('',0,array_replace($aValues,['action'=>'delete']),false)->nStatus===400,'controller rejects unconfirmed deletion');
        fnCheck($oPlans->get()['plans']===[],'permission tests did not create plan');

        try { $oPlans->save('',0,array_replace($aValues,['action'=>'delete']),false,$nNow); fnCheck(false,'unconfirmed destructive plan'); } catch (\InvalidArgumentException $oError) {}
        $aBackup = $oPlans->save('',0,$aValues,false,$nNow)['plans'][0];
        $oPlans->save('',0,array_replace($aValues,['name'=>'Weekly empty delete','action'=>'delete','levels'=>[4]]),true,$nNow);
        $oPlans->save('',0,array_replace($aValues,['name'=>'Disabled','enabled'=>false,'action'=>'backup_delete']),false,$nNow);
        fnCheck(count($oPlans->get()['plans'])===3 && $oPlans->get()['plans'][2]['next']===0,'multiple plans independent and disabled');
        $oPlans->run($nDue-1);
        fnCheck($oPlans->get()['plans'][0]['last']===null && glob($sPlanDir.'/.hc-clean-*')===[],'nothing before due');
        $oPlanDb->bFailMaintenance=true;
        try {$oPlans->run($nDue); fnCheck(false,'reservation failure accepted');} catch (\RuntimeException $oError) {fnCheck($oError->getMessage()==='simulated reservation failure','reservation error');}
        $oPlanDb->bFailMaintenance=false;
        fnCheck(file_get_contents($sPlanPath)===$sOriginal && glob($sPlanDir.'/.hc-clean-*')===[],'failed reservation no I/O');
        $oPlans->run($nDue);
        $aDone = $oPlans->get()['plans'][0];
        fnCheck($aDone['last']['status']==='ok' && $aDone['last']['matched']===1 && $aDone['last']['removed']===0 && $aDone['last']['skipped']===1,'selective backup successful');
        fnCheck($aDone['next']===strtotime('2026-12-28T02:00:00Z') && $aDone['revision']>$aBackup['revision'],'persisted next and revision');
        $sSaved = $sPlanDir.'/'.$aDone['last']['backup'];
        fnCheck(file_get_contents($sSaved)===$sInfoRecord && file_get_contents($sPlanPath)===$sOriginal,'backup preserves exact active log and selected raw bytes');
        fnCheck((fileperms($sSaved)&0777)===0600 && is_file(dirname($sSaved).'/complete.json'),'managed private backup');
        fnCheck($oPlans->get()['plans'][1]['last']===null,'only one due plan per tick, backup first');
        try {$oPlans->remove($aDone['id'],$aBackup['revision']);fnCheck(false,'stale revision accepted');} catch (\RuntimeException $oError) {}
        $oPlans->run($nDue);
        $aEmpty = $oPlans->get()['plans'][1];
        fnCheck($aEmpty['last']['status']==='ok' && $aEmpty['last']['removed']===0 && $aEmpty['values']['enabled'],'no matches succeeds without rewriting');
        $oPlans->run($nDue);
        fnCheck(count(glob($sPlanDir.'/.hc-clean-*'))===1 && $oPlans->get()['plans'][0]['revision']===$aDone['revision'],'no duplicate due run');
        // Odebrání jen plánu, nikoli jeho záloh.
        $oPlans->remove($aDone['id'],$aDone['revision']);
        fnCheck(is_file($sSaved) && count($oPlans->get()['plans'])===2,'plan removal keeps backup');
        // Před neúplným logem se plán pozastaví; další cron nepokračuje.
        file_put_contents($sPlanPath,'{"level":',FILE_APPEND);
        $aIncomplete = $oPlans->save('',0,array_replace($aValues,['name'=>'Incomplete','action'=>'backup_delete']),true,$nDue)['plans'][2];
        $nFailDue = $aIncomplete['next'];
        // Druhý plán je také splatný, ale kombinované záloha/mazání má přednost.
        $oPlans->run($nFailDue);
        $aFailed = $oPlans->get()['plans'][2];
        fnCheck($aFailed['last']['status']==='failed' && !$aFailed['values']['enabled'] && $aFailed['next']===0,'failed backup+delete pauses');
        fnCheck(file_get_contents($sPlanPath)===$sOriginal.'{"level":','failed action leaves log unchanged');
        // Simulovaný pád po rezervaci – nikdy se neopakuje bez rozhodnutí správce.
        $aState = json_decode($oPlanDb->aRows['hc_hclog_maintenance'][1]['payload'],true);
        $aState[1]['values']['enabled']=true; $aState[1]['next']=$nFailDue+60;
        $aState[1]['last']=['status'=>'running','scheduled'=>$nFailDue,'started'=>$nFailDue];
        $oPlanDb->aRows['hc_hclog_maintenance'][1]['payload']=json_encode($aState);
        $oPlans->run($nFailDue);
        $aInterrupted = $oPlans->get()['plans'][1];
        fnCheck($aInterrupted['last']['status']==='interrupted' && !$aInterrupted['values']['enabled'],'abandoned reservation paused');
        // Skutečná publikace je testována jen tam, kde souborový systém podporuje hardlinky.
        file_put_contents($sPlanPath,$sOriginal);
        if (@link($sPlanPath,$sPlanDir.'/probe')) {
            unlink($sPlanDir.'/probe');
            $oNativeDb = new \OCP\IDBConnection();
            $oNativeStats = new Statistics($oNativeDb,$oPlanConfig,new \OCP\App\IAppManager(),new ExternalLogQueue($oNativeDb,$oPlanConfig,new \OCP\Security\ICrypto()));
            $oNative = new MaintenancePlans($oNativeDb,$oNativeStats,$oPlanPolicy);
            $oNative->save('',0,array_replace($aValues,['action'=>'backup_delete']),true,$nNow);
            $oNative->run($nDue);
            $aNative = $oNative->get()['plans'][0]['last'];
            fnCheck($aNative['status']==='ok' && $aNative['removed']===1 && $aNative['backup']!==null,'native backup then delete');
            fnCheck(file_get_contents($sPlanPath)===$sErrorRecord.$sUnclearRecord && file_get_contents($sPlanDir.'/'.$aNative['backup'])===$sInfoRecord,'native exact backup and kept log');
            fnCheck($oNativeStats->history('2026-12-21','2026-12-21')['days']['2026-12-21']['counts']===[0,1,0,1,0],'statistics survive automatic cleanup');
            $oNative->save('',0,array_replace($aValues,['action'=>'delete','levels'=>[3]]),true,$nNow);
            $oNative->run($nDue);
            $aNative = $oNative->get()['plans'][1]['last'];
            fnCheck($aNative['status']==='ok' && $aNative['removed']===1 && $aNative['backup']===null && file_get_contents($sPlanPath)===$sUnclearRecord,'native delete only');
            echo "PASS: scheduled native backup then delete and delete only\n";
        } else {
            echo "NOT_RUN: scheduled native deletion (hardlinks unsupported)\n";
        }
        echo "PASS: maintenance schedule, DST, administrator permission, validation and confirmation, plan CRUD/revisions, reservation failure, selective backup, one due per tick, interrupted/failed pause, no duplicate execution\n";
    } finally {
        foreach (glob($sPlanDir.'/.hc-clean-*') as $sSub) {
            foreach (glob($sSub.'/*') as $sFile) unlink($sFile);
            rmdir($sSub);
        }
        foreach (glob($sPlanDir.'/*') as $sFile) unlink($sFile);
        @unlink($sPlanDir.'/.hc-log-statistics.lock');
        rmdir($sPlanDir);
    }

    // Externí přenos: nový kurzor, výběr, opakovaný text, rollback, formáty.
    $sFwdDir=sys_get_temp_dir().'/hcfwd-'.bin2hex(random_bytes(6));mkdir($sFwdDir,0700);
    $sFwdPath=$sFwdDir.'/nextcloud.log';
    try {
        $oFwdDb=new \OCP\IDBConnection();$oFwdConfig=new \OCP\IConfig($sFwdDir);
        $oQueue=new ExternalLogQueue($oFwdDb,$oFwdConfig,new \OCP\Security\ICrypto());
        $oFwdStats=new Statistics($oFwdDb,$oFwdConfig,new \OCP\App\IAppManager(),$oQueue);
        $oHttp=new \OCP\Http\Client\IClientService();$oFwd=new ExternalLogForwarder($oFwdStats,$oQueue,new ExternalLogTransport($oHttp));
        $sRaw=rtrim(fnLine('2026-12-23T12:00:00+02:00',3,'core','synthetic error'));
        $sLine=$sRaw."\n";file_put_contents($sFwdPath,$sLine);
        $aProfile=array_replace(ForwardSettings::defaults(),['enabled'=>true,'transport'=>'gelf','url'=>'https://graylog.example.org/gelf','levels'=>[3],'header'=>'X-Test']);
        fnCheck(!$oFwd->get()['settings']['enabled'],'default disabled');
        try {$oFwd->save($aProfile,'synthetic',false,false);throw new \LogicException('consent missing');} catch (\RuntimeException $oError) {fnCheck($oError->getMessage()==='Confirm forwarding detailed logs.','consent');}
        $oFwd->save($aProfile,'synthetic',false,true);
        fnCheck($oQueue->meta()['pending']===0,'no historical replay');
        file_put_contents($sFwdPath,$sLine.$sLine.fnLine('2026-12-23T12:01:00Z',1),FILE_APPEND);
        $oFwdStats->locked(fn()=>$oFwdStats->collect($sFwdPath));
        fnCheck($oQueue->meta()['pending']===2,'individual duplicates and filter');
        $aRows=$oFwdDb->aRows['hc_hclog_fwd_queue'];
        fnCheck(count(array_unique(array_column($aRows,'event_id')))===2 && $oQueue->decrypt($aRows[1]['payload'])===$sRaw && !str_contains($aRows[1]['payload'],$sRaw),'encrypted raw and unique ids');
        $oFwdStats->locked(fn()=>$oFwdStats->collect($sFwdPath));
        fnCheck($oQueue->meta()['pending']===2,'no repeated scan');
        file_put_contents($sFwdPath,$sLine,FILE_APPEND);$oFwdDb->bFailState=true;
        try {$oFwdStats->locked(fn()=>$oFwdStats->collect($sFwdPath));} catch (\RuntimeException) {}
        $oFwdDb->bFailState=false;fnCheck($oQueue->meta()['pending']===2,'atomic rollback');
        $oFwdStats->locked(fn()=>$oFwdStats->collect($sFwdPath));fnCheck($oQueue->meta()['pending']===3,'retry capture');
        $aSys=ForwardSettings::defaults();$sId=str_repeat('a',32);
        fnCheck(ExternalLogTransport::syslog($aSys,$sRaw,$sId)==='<131>1 2026-12-23T10:00:00.000000Z Nextcloud core - '.$sId.' - '.$sRaw,'RFC5424 severity timestamp and untouched body');
        $oTransport=new ExternalLogTransport($oHttp);
        $hUdp=@stream_socket_server('udp://127.0.0.1:0',$nErrno,$sErr,STREAM_SERVER_BIND);
        if ($hUdp) {
            try {
                stream_set_timeout($hUdp,2);
                $aUdp=array_replace($aSys,['host'=>'127.0.0.1','port'=>(int)substr(strrchr(stream_socket_get_name($hUdp,false),':'),1)]);
                fnCheck($oTransport->send($aUdp,'',$sRaw,$sId)==='sent','UDP socket send');
                fnCheck(stream_socket_recvfrom($hUdp,65535)===ExternalLogTransport::syslog($aUdp,$sRaw,$sId),'UDP receiver exact RFC5424');
                $sLong=json_encode(['level'=>3,'message'=>str_repeat('x',66000)]);
                fnCheck($oTransport->send($aUdp,'',$sLong,$sId)==='oversized','oversized UDP not truncated');
                echo "PASS: local UDP receiver and size limit\n";
            } finally {fclose($hUdp);}
        } else echo "NOT_RUN: local UDP socket binding unavailable\n";
        $aGelf=ExternalLogTransport::gelf($aProfile,$sRaw,$sId);
        fnCheck($aGelf['full_message']===$sRaw && $aGelf['level']===3 && $aGelf['_event_id']===$sId,'GELF full raw');
        $oHttp->nCode=503;$oFwd->run();
        fnCheck($oQueue->meta()['pending']===3 && $oQueue->meta()['retryAt']>time(),'failure retains queue');
        $aMeta=$oQueue->meta();$aMeta['retryAt']=0;$oQueue->writeMeta($aMeta);$oHttp->nCode=202;$oFwd->run();
        fnCheck($oQueue->meta()['pending']===0 && $oQueue->meta()['sent']===3,'successful retry drains matching entries');
        fnCheck(json_decode($oHttp->aPosts[1][1]['body'],true)['full_message']===$sRaw && $oHttp->aPosts[1][1]['headers']['X-Test']==='synthetic','HTTP payload and header');
        fnCheck(!str_contains(json_encode($oFwd->get()),'synthetic'),'secret not exposed');
        $oFwd->test(time());$aTest=json_decode(end($oHttp->aPosts)[1]['body'],true);
        fnCheck(json_decode($aTest['full_message'],true)['test']===true,'synthetic test only');
        $oUnauthorized=new \OCA\HcHclogmanager\Controller\ExternalLogController(new \OCP\IRequest(),new \OCP\IUserSession(new \OCP\User('ordinary')),new \OCP\IGroupManager(),$oFwd,new \OCP\AppFramework\Utility\ITimeFactory(time()));
        fnCheck($oUnauthorized->settings()->nStatus===403 && $oUnauthorized->test()->nStatus===403,'administrator only');
        $aMeta=$oQueue->meta();$aMeta['bytes']=ExternalLogQueue::MAX_BYTES;$oQueue->writeMeta($aMeta);file_put_contents($sFwdPath,$sLine,FILE_APPEND);
        $aState=$oFwdStats->locked(fn()=>$oFwdStats->collect($sFwdPath));
        fnCheck($aState['remaining']>0 && $oQueue->meta()['blocked'],'backpressure stops cursor');
        $aMeta=$oQueue->meta();$aMeta['bytes']=0;$oQueue->writeMeta($aMeta);
        $oFwdStats->locked(fn()=>$oFwdStats->collect($sFwdPath));fnCheck($oQueue->meta()['pending']===1,'backpressure recovery');
        $aDisabled=array_replace($aProfile,['enabled'=>false]);$oFwd->save($aDisabled,'',false,false);
        $aNewTarget=array_replace($aDisabled,['url'=>'https://other.example.org/gelf']);
        try {$oFwd->save($aNewTarget,'synthetic',false,false);throw new \LogicException('pending consent missing');} catch (\RuntimeException $oError) {fnCheck($oError->getMessage()==='Drain or discard the pending queue before changing destination.','pending target protected');}
        $oFwd->save($aNewTarget,'synthetic',false,false,true);
        fnCheck($oQueue->meta()['pending']===1 && !$oFwd->get()['settings']['enabled'],'explicit move retains queue and remains disabled');
        $oFwd->purge(true);fnCheck($oQueue->meta()['discarded']===1 && $oQueue->meta()['pending']===0,'explicit discard');
        echo "PASS: external logging consent, selection, raw formats, individual duplicate records, atomic cursor, retries, synthetic test, admin access and backpressure\n";
    } finally { @unlink($sFwdPath);@unlink($sFwdDir.'/.hc-log-statistics.lock');rmdir($sFwdDir); }

}
