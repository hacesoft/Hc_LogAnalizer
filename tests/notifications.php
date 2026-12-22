<?php
/**
 * Regresní test čistého plánování, izolace správců a soukromí NTFY bez sítě.
 * Předpony: a pole, n číslo, s řetězec, b bool, o objekt, fn funkce.
 * 2026-12-21 / 1.0.18: syntetická data a náhrady OCP.
 * 2026-12-22 / 1.0.24: nativní notifikace, oddělení kanálů a vykreslení.
 */
declare(strict_types=1);

namespace OCP {
    class IConfig {
        public array $aValues = [];

        // -------------------------------------------------------------------
        /** Inicializuje náhradu konfigurace. @param string $sDirectory Adresář testu. */
        public function __construct(private string $sDirectory) {}

        // -------------------------------------------------------------------
        /** Vrátí testovací systémovou hodnotu. @param string $sKey Klíč. @param mixed $oDefault Výchozí hodnota. @return mixed */
        public function getSystemValue($sKey,$oDefault=null) {return $sKey==='datadirectory'?$this->sDirectory:$oDefault;}

        // -------------------------------------------------------------------
        /** Čte paměťovou konfiguraci. @param string $sUid Účet. @param string $sApp Aplikace. @param string $sKey Klíč. @param string $sDefault Výchozí hodnota. @return string */
        public function getUserValue($sUid,$sApp,$sKey,$sDefault='') {return $this->aValues[$sUid][$sApp][$sKey]??$sDefault;}

        // -------------------------------------------------------------------
        /** Zapíše paměťovou konfiguraci. @param string $sUid Účet. @param string $sApp Aplikace. @param string $sKey Klíč. @param string $sValue Hodnota. @return void */
        public function setUserValue($sUid,$sApp,$sKey,$sValue) {$this->aValues[$sUid][$sApp][$sKey]=$sValue;}
    }
    class User {

        // -------------------------------------------------------------------
        /** Vytvoří testovací účet. @param string $sUid ID. @param bool $bEnabled Aktivita. */
        public function __construct(private string $sUid,public bool $bEnabled=true) {}

        // -------------------------------------------------------------------
        /** Vrátí ID účtu. @return string */
        public function getUID() {return $this->sUid;}

        // -------------------------------------------------------------------
        /** Vrátí aktivitu účtu. @return bool */
        public function isEnabled() {return $this->bEnabled;}
    }
    class IUserManager {
        public array $aUsers;

        // -------------------------------------------------------------------
        /** Vytvoří tři testovací účty. */
        public function __construct() {$this->aUsers=['admin1'=>new User('admin1'),'admin2'=>new User('admin2'),'user'=>new User('user')];}

        // -------------------------------------------------------------------
        /** Najde účet. @param string $sUid ID. @return User|null */
        public function get($sUid) {return $this->aUsers[$sUid]??null;}
    }
    class IGroupManager {
        public array $aAdmins=['admin1','admin2'];

        // -------------------------------------------------------------------
        /** Vytvoří správce skupin. @param IUserManager $oUsers Účty. */
        public function __construct(private IUserManager $oUsers) {}

        // -------------------------------------------------------------------
        /** Ověří členství v testovací skupině. @param string $sUid ID. @return bool */
        public function isAdmin($sUid) {return in_array($sUid,$this->aAdmins,true);}

        // -------------------------------------------------------------------
        /** Vrátí skupinu administrátorů. @param string $sId ID. @return self|null */
        public function get($sId) {return $sId==='admin'?$this:null;}

        // -------------------------------------------------------------------
        /** Vrátí členy testovací skupiny. @return array */
        public function getUsers() {return array_intersect_key($this->oUsers->aUsers,array_flip($this->aAdmins));}
    }
    class IURLGenerator {
        /** Vrátí syntetickou cestu ikony. */
        public function imagePath($sApp,$sFile) {return '/apps/'.$sApp.'/img/'.$sFile;}
        /** Vrátí syntetický absolutní odkaz. */
        public function getAbsoluteURL($sPath) {return 'https://example.test'.$sPath;}
        /** Vrátí syntetický odkaz na routu. */
        public function linkToRouteAbsolute($sRoute) {return 'https://example.test/'.$sRoute;}
    }
    class IRequest {}
    class IUserSession {

        // -------------------------------------------------------------------
        /** Vytvoří relaci. @param User|null $oUser Účet. */
        public function __construct(public ?User $oUser) {}

        // -------------------------------------------------------------------
        /** Vrátí účet relace. @return User|null */
        public function getUser() {return $this->oUser;}
    }
}
namespace OCP\Security {
    class ICrypto {

        // -------------------------------------------------------------------
        /** Simuluje šifrování, není kryptografické. @param string $sToken Testovací token. @return string */
        public function encrypt($sToken) {return 'encrypted:'.base64_encode($sToken);}

        // -------------------------------------------------------------------
        /** Dekóduje testovací token. @param string $sCipher Testovací šifra. @return string */
        public function decrypt($sCipher) {return base64_decode(substr($sCipher,10));}
    }
}
namespace OCP\L10N {
    class IFactory {

        // -------------------------------------------------------------------
        /** Vrátí jazyk testovacího účtu. @param object $oUser Účet. @return string */
        public function getUserLanguage($oUser) {return 'en';}

        // -------------------------------------------------------------------
        /** Vrátí překladač. @param string $sApp Aplikace. @param string $sLang Jazyk. @return self */
        public function get($sApp,$sLang) {return $this;}

        // -------------------------------------------------------------------
        /** Vrátí anglický klíč. @param string $sKey Klíč. @return string */
        public function t($sKey) {return $sKey;}
    }
}
namespace OCP\App {
    class IAppManager {
        public bool $bEnabled = true;
        /** Simuluje dostupnost aplikace pro příjemce. */
        public function isEnabledForUser($sApp,$oUser) {return $sApp==='notifications' && $this->bEnabled;}
    }
}
namespace OCP\Notification {
    interface INotifier {
        public function getID(): string;
        public function getName(): string;
        public function prepare(INotification $oNotification,string $sLanguage): INotification;
    }
    class UnknownNotificationException extends \Exception {}
    class AlreadyProcessedException extends \Exception {}
    class INotification {
        public array $aData=[];
        // -------------------------------------------------------------------
        /** Zachytí řetězené volání veřejného API a vrátí uloženou hodnotu. */
        public function __call($sName,$aArgs) {
            if (str_starts_with($sName,'set')) {
                $this->aData[substr($sName,3)]=$aArgs;
                return $this;
            }
            if ($sName==='getObjectType') return $this->aData['Object'][0];
            if ($sName==='getSubjectParameters') return $this->aData['Subject'][1];
            if (str_starts_with($sName,'get')) return $this->aData[substr($sName,3)][0];
            throw new \RuntimeException('Unknown mock method');
        }
    }
    class IManager {
        public array $aNotifications=[];
        public bool $bFail=false;
        /** Vytvoří syntetickou notifikaci. */
        public function createNotification() {return new INotification();}
        /** Zachytí nativní doručení nebo simuluje chybu. */
        public function notify(INotification $oNotification) {
            if ($this->bFail) throw new \RuntimeException('Synthetic failure');
            $this->aNotifications[]=$oNotification;
        }
    }
}
namespace OCP\Http\Client {
    class IClientService {
        public array $aCalls=[];
        public int $nStatus=200;

        // -------------------------------------------------------------------
        /** Vrátí náhradu HTTP klienta. @return self */
        public function newClient() {return $this;}

        // -------------------------------------------------------------------
        /** Zaznamená volání do paměti, bez sítě. @param string $sUrl URL. @param array $aOptions Volby. @return self */
        public function post($sUrl,$aOptions) {$this->aCalls[]=[$sUrl,$aOptions];return $this;}

        // -------------------------------------------------------------------
        /** Vrátí simulovaný stav HTTP. @return int */
        public function getStatusCode() {return $this->nStatus;}
    }
}
namespace OCP\AppFramework {
    class Controller {public function __construct(...$aArgs) {}}
}
namespace OCP\AppFramework\Http {
    class DataResponse {

        // -------------------------------------------------------------------
        /** Uloží testovací odpověď. @param array $aData Data. @param int $nStatus Stav HTTP. */
        public function __construct(public array $aData,public int $nStatus=200) {}

        // -------------------------------------------------------------------
        /** Simuluje zápis hlavičky bez I/O. @param mixed ...$aArgs Argumenty. @return void */
        public function addHeader(...$aArgs) {}
    }
}
namespace OCA\HcHclogmanager\AppInfo {
    class Application {const APP_ID='hc_hclogmanager';}
}
namespace OCA\HcHclogmanager\Service {
    class Statistics {
        public array $aSnapshot=['counts'=>[10,20,30,40,50],'epoch'=>0,'updated'=>0,'remaining'=>0];
        public int $nCollect=0;

        // -------------------------------------------------------------------
        /** Provede callback bez souběhu. @param callable $fnWork Akce. @return mixed */
        public function locked($fnWork) {return $fnWork();}

        // -------------------------------------------------------------------
        /** Vrátí testovací počty. @return array */
        public function notificationSnapshot() {return $this->aSnapshot;}

        // -------------------------------------------------------------------
        /** Vrátí fiktivní cestu. @return string */
        public function path() {return '/not-a-real-log';}

        // -------------------------------------------------------------------
        /** Simuluje sběr zvýšením čítače volání. @param string $sPath Cesta. @return array */
        public function collect($sPath) {$this->nCollect++;$this->aSnapshot['updated']=time();return [];}
    }
}
namespace {
    use OCA\HcHclogmanager\Service\NotificationSettings as Settings;
    use OCA\HcHclogmanager\Service\NotificationPlan as Plan;
    use OCA\HcHclogmanager\Service\NtfyPublisher;
    use OCA\HcHclogmanager\Service\Notifications;
    use OCA\HcHclogmanager\Service\Statistics;
    use OCA\HcHclogmanager\Controller\NotificationController;
    foreach (['NotificationSettings','NotificationPlan','NotificationMessage','NtfyPublisher','NextcloudNotificationPublisher','Notifications'] as $sClass) {
        require __DIR__.'/../src/lib/Service/'.$sClass.'.php';
    }
    require __DIR__.'/../src/lib/Controller/NotificationController.php';
    require __DIR__.'/../src/lib/Notification/Notifier.php';

    // -------------------------------------------------------------------
    /**
     * Ověří výsledek nezávisle na konfiguraci PHP assertions.
     * @param bool $bOk Podmínka.
     * @param string $sLabel Název scénáře.
     * @return void
     */
    function fnCheck(bool $bOk,string $sLabel): void {if (!$bOk) throw new \RuntimeException($sLabel);}


    // -------------------------------------------------------------------
    /**
     * Ověří vyvolání validační výjimky pro odmítnuté nastavení.
     * @param callable $fnAction Akce.
     * @return void
     */
    function fnReject(callable $fnAction): void {
        try {$fnAction();} catch (\InvalidArgumentException) {return;}
        throw new \RuntimeException('Expected validation failure');
    }

    $aSettings=Settings::validate(Settings::defaults());
    fnCheck(!$aSettings['enabled'] && Settings::threshold($aSettings)===60,'safe defaults, default threshold');
    foreach (['https://user:pass@example.org','https://example.org?x=y','file:///etc/passwd','https://example.org/../private','https://example.org\\@evil.org','http://example.org'] as $sUrl) {
        fnReject(fn()=>Settings::validate(array_replace($aSettings,['server'=>'private','url'=>$sUrl])));
    }
    foreach (['quietMinutes'=>16,'levels'=>[5],'topic'=>'bad/topic','dailyTime'=>'25:00','timezone'=>'invalid','enabled'=>'false'] as $sKey=>$oValue) {
        fnReject(fn()=>Settings::validate(array_replace($aSettings,[$sKey=>$oValue])));
    }
    $aPrivate=Settings::validate(array_replace($aSettings,['server'=>'private','url'=>'http://192.168.1.10:8080','allowLocal'=>true,'topic'=>'test-channel']));
    fnReject(fn()=>Settings::validateDestination($aPrivate,'token'));
    $aSettings=array_replace($aSettings,['enabled'=>true,'topic'=>'test-channel','quietMinutes'=>5,'maxMinutes'=>15]);
    $nStart=strtotime('2026-12-21 08:00:00 UTC');
    $aSnap=['counts'=>[50,50,50,50,50],'epoch'=>0,'updated'=>$nStart,'remaining'=>0];
    $aState=Plan::start($aSettings,$aSnap,$nStart);
    fnCheck(Plan::decide($aSettings,$aState,$nStart)===null,'no old notifications');
    $aSnap['counts']=[80,90,52,51,50];
    $aState=Plan::observe($aSettings,$aState,$aSnap,$nStart+60);
    fnCheck($aState['pending']===[0,0,2,1,0],'selected levels only');
    $aState=Plan::observe($aSettings,$aState,$aSnap,$nStart+120);
    fnCheck(Plan::decide($aSettings,$aState,$nStart+300)===null,'no premature quiet');
    $aSnap['counts'][2]++;
    $aState=Plan::observe($aSettings,$aState,$aSnap,$nStart+330);
    fnCheck(Plan::decide($aSettings,$aState,$nStart+360)===null,'quiet restarts');
    $aSnap['counts'][4]++;
    $aState=Plan::observe($aSettings,$aState,$aSnap,$nStart+900);
    fnCheck(Plan::decide($aSettings,$aState,$nStart+960)['counts']===[0,0,3,1,1],'maximum wait despite burst');
    Plan::complete($aSettings,$aState,'batch',$nStart+960,false);
    fnCheck(Plan::decide($aSettings,$aState,$nStart+1000)===null && array_sum($aState['pending'])===5,'failure retains batch');
    $aState=json_decode(json_encode($aState),true);
    fnCheck(Plan::decide($aSettings,$aState,$nStart+1260)['kind']==='batch','retry after five minutes');
    Plan::complete($aSettings,$aState,'batch',$nStart+1260,true);
    fnCheck(Plan::decide($aSettings,$aState,$nStart+1261)===null,'success drains batch');

    $aDaily=array_replace($aSettings,['mode'=>'daily','alarm'=>true,'baseline'=>30,'increase'=>100,'minimum'=>5,'timezone'=>'Europe/Prague','dailyTime'=>'20:00']);
    $aState=Plan::start($aDaily,$aSnap,$nStart);
    $nDue=$aState['due'];
    fnCheck(gmdate('H:i',$nDue)==='19:00','timezone winter');
    $aSnap['counts'][2]+=59;
    $aState=Plan::observe($aDaily,$aState,$aSnap,$nStart+60);
    fnCheck(Plan::decide($aDaily,$aState,$nStart+60)===null,'below alarm threshold');
    $aSnap['counts'][2]++;
    $aState=Plan::observe($aDaily,$aState,$aSnap,$nStart+120);
    fnCheck(Plan::decide($aDaily,$aState,$nStart+120)['kind']==='alarm','immediate alarm at threshold');
    Plan::complete($aDaily,$aState,'alarm',$nStart+120,true);
    fnCheck(Plan::decide($aDaily,$aState,$nStart+121)===null,'one alarm per period');
    fnCheck(Plan::decide($aDaily,$aState,$nDue)===null && $aState['due']>$nDue,'alarm replaces summary');
    $aState=Plan::start($aDaily,$aSnap,$nStart);
    fnCheck(Plan::decide($aDaily,$aState,$nDue)['counts']===[0,0,0,0,0],'zero daily summary');
    fnCheck(Settings::threshold(array_replace($aDaily,['baseline'=>0,'minimum'=>3]))===3,'zero normal count');
    // Kombinovaný režim: denní souhrn pokryje čekající záznamy, neovlivní další okno.
    $aBoth=array_replace($aDaily,['mode'=>'both','alarm'=>false]);
    $aState=Plan::start($aBoth,$aSnap,$nStart);
    $aSnap['counts'][2]+=2;
    $aState=Plan::observe($aBoth,$aState,$aSnap,$nDue-60);
    fnCheck(Plan::decide($aBoth,$aState,$nDue)['kind']==='daily','daily priority over pending batch');
    Plan::complete($aBoth,$aState,'daily',$nDue,true);
    fnCheck(array_sum($aState['pending'])===0 && array_sum($aState['window'])===0,'daily covers pending counts');
    $aKeep=array_replace($aDaily,['dailyAfterAlarm'=>true,'baseline'=>0,'minimum'=>1]);
    $aState=Plan::start($aKeep,$aSnap,$nStart);
    $aSnap['counts'][3]++;
    $aState=Plan::observe($aKeep,$aState,$aSnap,$nStart+1);
    Plan::complete($aKeep,$aState,'alarm',$nStart+1,true);
    fnCheck(Plan::decide($aKeep,$aState,$nDue)['kind']==='daily','optional report after alarm');
    $nDst=Plan::nextDaily($aDaily,strtotime('2026-03-29 08:00:00 UTC'));
    fnCheck(gmdate('H:i',$nDst)==='18:00','timezone summer');
    $aState=Plan::start($aDaily,$aSnap,$nStart);
    $aSnap['epoch']++;
    $aSnap['counts'][4]+=999;
    $aState=Plan::observe($aDaily,$aState,$aSnap,$nStart+60);
    fnCheck($aState['gap'] && array_sum($aState['window'])===0,'no duplicate flood on lost cursor');

    $oHttp=new \OCP\Http\Client\IClientService();
    $oPublisher=new NtfyPublisher($oHttp);
    $aPublic=Settings::validate(array_replace($aSettings,['url'=>'https://wrong.example.org','allowLocal'=>true]));
    fnCheck($oPublisher->publish($aPublic,'tk_example','batch',[777,888,5,2,1],fn($sKey)=>$sKey),'http transport');
    [$sUrl,$aOpts]=$oHttp->aCalls[0];
    $aBody=json_decode($aOpts['body'],true);
    fnCheck($sUrl==='https://ntfy.sh/' && !$aOpts['allow_redirects'] && !$aOpts['nextcloud']['allow_local_address'] && $aOpts['verify'],'fixed public target, TLS, redirects and local protection');
    fnCheck($aOpts['headers']['Authorization']==='Bearer tk_example' && $aOpts['headers']['User-Agent']==='Hc LogManager','token only header');
    fnCheck(array_keys($aBody)===['topic','title','message','priority','tags'] && !str_contains($aOpts['body'],'tk_example') && !str_contains($aOpts['body'],'777') && $aBody['priority']===5 && str_contains($aBody['message'],'Total: 8'),'allowlist and level privacy');
    $oHttp->nStatus=302;
    fnCheck(!$oPublisher->publish($aPublic,'','test',[0,0,0,0,0],fn($sKey)=>$sKey),'reject redirects');
    $oHttp->nStatus=200;
    $sDir=sys_get_temp_dir().'/hcntfy-'.bin2hex(random_bytes(6));mkdir($sDir,0700);
    $oConfig=new \OCP\IConfig($sDir);
    $oUsers=new \OCP\IUserManager();
    $oGroups=new \OCP\IGroupManager($oUsers);
    $oStats=new Statistics();
    $oNativeManager=new \OCP\Notification\IManager();
    $oNativeApps=new \OCP\App\IAppManager();
    $oNativePublisher=new \OCA\HcHclogmanager\Service\NextcloudNotificationPublisher($oNativeManager,$oNativeApps,$oUsers);
    $oService=new Notifications($oConfig,$oGroups,$oUsers,new \OCP\Security\ICrypto(),new \OCP\L10N\IFactory(),$oStats,$oPublisher,$oNativePublisher);
    $oSession=new \OCP\IUserSession($oUsers->get('user'));
    $oController=new NotificationController(new \OCP\IRequest(),$oSession,$oGroups,$oService);
    fnCheck($oController->settings()->nStatus===403 && $oController->save($aSettings)->nStatus===403 && $oController->test()->nStatus===403,'non-admin all endpoints refused');
    fnCheck($oController->nativeSettings()->nStatus===403 && $oController->nativeSave([])->nStatus===403 && $oController->nativeTest()->nStatus===403,'native non-admin refused');
    $oSession->oUser=null;
    fnCheck($oController->test()->nStatus===403,'anonymous refused');
    $oSession->oUser=$oUsers->get('admin1');
    $aDisabled=array_replace($aSettings,['enabled'=>false]);
    $nBefore=count($oHttp->aCalls);
    fnCheck($oController->save($aDisabled,'tk_first')->nStatus===200,'save disabled profile');
    fnCheck($oController->settings()->aData['hasToken'] && !str_contains(json_encode($oController->settings()->aData),'tk_first'),'token masked');
    $oService->run();
    fnCheck(count($oHttp->aCalls)===$nBefore && $oStats->nCollect===0,'disabled cron no scan or HTTP');
    fnCheck($oController->test()->aData['ok'] && count($oHttp->aCalls)===$nBefore+1,'test allowed while disabled');
    fnCheck($oController->test()->nStatus===409,'test cooldown');
    $aInstant=array_replace($aSettings,['quietMinutes'=>0]);
    fnCheck($oController->save($aInstant)->nStatus===200,'activation sets baseline');
    $oService->save('admin2',array_replace($aInstant,['topic'=>'second-channel','levels'=>[4]]),'',false);
    $nBefore=count($oHttp->aCalls);
    $oService->run();
    fnCheck(count($oHttp->aCalls)===$nBefore,'no old backlog');
    $oStats->aSnapshot['counts'][2]+=3;
    $oStats->aSnapshot['counts'][4]+=1;
    $oService->run();
    fnCheck(count($oHttp->aCalls)===$nBefore+2,'independent admins and channels');
    $aBodies=array_map(fn($aCall)=>json_decode($aCall[1]['body'],true),array_slice($oHttp->aCalls,-2));
    fnCheck($aBodies[0]['topic']==='test-channel' && str_contains($aBodies[0]['message'],'Total: 4') && $aBodies[1]['topic']==='second-channel' && str_contains($aBodies[1]['message'],'Total: 1'),'per-admin filtering');
    $oService->run();
    fnCheck(count($oHttp->aCalls)===$nBefore+2,'cron rerun no duplicates');
    $oGroups->aAdmins=['admin1'];
    $oStats->aSnapshot['counts'][4]++;
    $oService->run();
    fnCheck(count($oHttp->aCalls)===$nBefore+3,'revoked admin no delivery');
    $aChanged=$oService->save('admin1',array_replace($aInstant,['topic'=>'changed-channel']),'',false);
    fnCheck(!$aChanged['hasToken'],'target change drops old token');
    $aNative=Settings::defaults('native');
    fnCheck(!$aNative['enabled'] && !isset($aNative['topic'],$aNative['server']) && !$oController->nativeSettings()->aData['settings']['enabled'],'native opt-in and no external fields');
    fnReject(fn()=>Settings::validate($aNative+['topic'=>'test'],'native'));
    $nHttp=count($oHttp->aCalls);
    fnCheck($oController->nativeTest()->aData['ok'] && count($oNativeManager->aNotifications)===1 && count($oHttp->aCalls)===$nHttp,'native test independent and no HTTP');
    fnCheck($oController->nativeTest()->nStatus===409,'native test cooldown');
    $aNative=array_replace($aNative,['enabled'=>true,'quietMinutes'=>0,'levels'=>[3]]);
    fnCheck($oController->nativeSave($aNative)->nStatus===200,'native activation');
    $oService->run();
    fnCheck(count($oNativeManager->aNotifications)===1,'native no historical flood');
    $oStats->aSnapshot['counts'][2]+=777;
    $oStats->aSnapshot['counts'][3]+=4;
    $oService->run();
    fnCheck(count($oNativeManager->aNotifications)===2 && count($oHttp->aCalls)===$nHttp+1,'both channels deliver');
    $oNotice=$oNativeManager->aNotifications[1];
    fnCheck($oNotice->getUser()==='admin1' && $oNotice->getSubject()==='batch' &&
        $oNotice->getSubjectParameters()===['levels'=>[3],'counts'=>[0,0,0,4,0]],'native recipient and strict counts');
    $oNotifier=new \OCA\HcHclogmanager\Notification\Notifier(new \OCP\L10N\IFactory(),new \OCP\IURLGenerator(),$oGroups,$oUsers);
    $oNotifier->prepare($oNotice,'en');
    fnCheck($oNotice->aData['ParsedSubject'][0]==='Nextcloud · New log entries' &&
        str_contains($oNotice->aData['ParsedMessage'][0],'Total: 4') && !str_contains($oNotice->aData['ParsedMessage'][0],'777') &&
        str_starts_with($oNotice->aData['Link'][0],'https://example.test/') && isset($oNotice->aData['Icon']),'native rendering and privacy');
    $oService->run();
    fnCheck(count($oNativeManager->aNotifications)===2,'native no duplicate on cron rerun');
    $oNativeApps->bEnabled=false;
    $oStats->aSnapshot['counts'][3]+=2;
    $oService->run();
    fnCheck($oController->nativeSettings()->aData['status']==='failed' && $oController->nativeSettings()->aData['pending']===2 &&
        $oController->settings()->aData['status']==='sent','native failure retains counts without blocking NTFY');
    $oNativeApps->bEnabled=true;
    $oService->save('admin1',array_replace($aNative,['enabled'=>false]),'',false,'native');
    fnCheck(!$oController->nativeSettings()->aData['settings']['enabled'] && $oController->settings()->aData['settings']['enabled'],'disable only native');
    $oGroups->aAdmins=[];
    try {$oNotifier->prepare($oNotice,'en');throw new \RuntimeException('demoted recipient rendered');}
    catch (\OCP\Notification\AlreadyProcessedException) {}
    echo "PASS: native notifications (opt-in, authorization, independent channels and cooldown, strict counts, rendering, failure isolation, disable and demotion)\n";
    echo "PASS: NTFY settings, batching, hard timeout, daily, zero baseline, alarm, gap, retry, privacy, transport options, independent admins, disabled state, test cooldown, revoked rights\n";
}
