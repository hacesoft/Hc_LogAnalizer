<?php
/**
 * Regrese oprávnění widgetu a jeho čtecí statistiky mimo běžící Nextcloud.
 * Náhrady OCP testují vlastní kód, nikoli frameworkový middleware.
 * Předpony: o objekt, a pole, s řetězec, n číslo, b bool, m smíšený typ.
 * 2026-12-20 / 1.0.11: první verze.
 */
// 2026-12-22 / 1.0.24: kontrola registrace nativního notifikátoru.
declare(strict_types=1);

namespace OCP {
    class IRequest {}
    class IUserSession {
        // -------------------------------------------------------------------
        /** @param object|null $oUser Simulovaná relace. */
        public function __construct(public ?object $oUser) {}


        // -------------------------------------------------------------------
        /** Vrátí aktuální relaci. @return object|null Simulovaný uživatel. */
        public function getUser(): ?object { return $this->oUser; }
    }
    class IGroupManager {
        // -------------------------------------------------------------------
        /** @param string $sUid UID uživatele. @return bool Zda jde o testovacího správce. */
        public function isAdmin(string $sUid): bool { return $sUid === 'admin'; }
    }
    class IConfig {
        public int $nReads = 0;

        // -------------------------------------------------------------------
        /** @param array $aSystem Testovací konfigurace. @param string $sSettings Osobní nastavení. */
        public function __construct(public array $aSystem, public string $sSettings = '') {}


        // -------------------------------------------------------------------
        /** @param string $sKey Klíč. @param mixed $mDefault Výchozí hodnota. @return mixed Nastavení; zvyšuje počítadlo čtení. */
        public function getSystemValue(string $sKey, mixed $mDefault): mixed {
            ++$this->nReads;
            return $this->aSystem[$sKey] ?? $mDefault;
        }


        // -------------------------------------------------------------------
        /** @param string $sUid UID. @param string $sApp Aplikace. @param string $sKey Klíč. @param string $sDefault Výchozí hodnota. @return string Testovací předvolby; zvyšuje počítadlo čtení. */
        public function getUserValue(string $sUid, string $sApp, string $sKey, string $sDefault): string {
            ++$this->nReads;
            return $this->sSettings;
        }
    }
    class IURLGenerator {
        // -------------------------------------------------------------------
        /** @param string $sUrl Relativní URL. @return string Absolutní testovací URL. */
        public function getAbsoluteURL(string $sUrl): string { return 'https://test.invalid'.$sUrl; }


        // -------------------------------------------------------------------
        /** @param string $sApp Aplikace. @param string $sIcon Ikona. @return string Simulovaná cesta ikony. */
        public function imagePath(string $sApp, string $sIcon): string { return '/apps/'.$sApp.'/img/'.$sIcon; }


        // -------------------------------------------------------------------
        /** @param string $sRoute Identifikátor trasy. @return string Testovací cesta aplikace. */
        public function linkToRoute(string $sRoute): string { return '/apps/hc_hclogmanager/'; }
    }
    class INavigationManager {}
    class Util {
        public static array $aAssets = [];

        // -------------------------------------------------------------------
        /** @param string $sApp Aplikace. @param string $sName Skript. @return void Přidá záznam do seznamu assetů. */
        public static function addScript(string $sApp, string $sName): void { self::$aAssets[] = 'js/'.$sName; }


        // -------------------------------------------------------------------
        /** @param string $sApp Aplikace. @param string $sName Styl. @return void Přidá záznam do seznamu assetů. */
        public static function addStyle(string $sApp, string $sName): void { self::$aAssets[] = 'css/'.$sName; }
    }
}
namespace OCP\Dashboard {
    interface IWidget {
        public function getId(): string;
        public function getTitle(): string;
        public function getOrder(): int;
        public function getIconClass(): string;
        public function getUrl(): ?string;
        public function load(): void;
    }
    interface IConditionalWidget extends IWidget { public function isEnabled(): bool; }
    interface IIconWidget extends IWidget { public function getIconUrl(): string; }
}
namespace OCP\AppFramework {
    class App {
        // -------------------------------------------------------------------
        /** @param string $sApp Identifikátor aplikace; testovací konstruktor bez vedlejších účinků. */
        public function __construct(string $sApp) {}
    }
    class Controller {
        // -------------------------------------------------------------------
        /** @param string $sApp Identifikátor. @param \OCP\IRequest $oRequest Požadavek; simulace bez I/O. */
        public function __construct(string $sApp, \OCP\IRequest $oRequest) {}
    }
}
namespace OCP\AppFramework\Bootstrap {
    interface IBootstrap {
        public function register(IRegistrationContext $oContext): void;
        public function boot(IBootContext $oContext): void;
    }
    class IRegistrationContext {
        public array $aWidgets = [];
        public array $aNotifiers = [];

        // -------------------------------------------------------------------
        /** @param string $sClass Widget. @return void Zapamatuje registraci. */
        public function registerDashboardWidget(string $sClass): void { $this->aWidgets[]=$sClass; }

        // -------------------------------------------------------------------
        /** @param string $sClass Notifikátor. @return void Zapamatuje registraci. */
        public function registerNotifierService(string $sClass): void { $this->aNotifiers[]=$sClass; }
    }
    class IBootContext {}
}
namespace OCP\AppFramework\Http {
    class DataResponse {
        public array $aHeaders = [];

        // -------------------------------------------------------------------
        /** @param array $aData Obsah odpovědi. @param int $nStatus Stav HTTP. */
        public function __construct(public array $aData, public int $nStatus = 200) {}


        // -------------------------------------------------------------------
        /** @param string $sKey Název hlavičky. @param string $sValue Hodnota. @return void Zapamatuje hlavičku. */
        public function addHeader(string $sKey, string $sValue): void { $this->aHeaders[$sKey]=$sValue; }
    }
}
namespace {
    use OCA\HcHclogmanager\AppInfo\Application;
    use OCA\HcHclogmanager\Controller\DashboardController;
    use OCA\HcHclogmanager\Dashboard\LogManagerWidget;
    use OCA\HcHclogmanager\Service\DisplaySettings;
    use OCP\{IConfig,IGroupManager,IRequest,IURLGenerator,IUserSession,Util};

    require __DIR__.'/../src/lib/AppInfo/Application.php';
    require __DIR__.'/../src/lib/Service/LogReader.php';
    require __DIR__.'/../src/lib/Service/DisplaySettings.php';
    require __DIR__.'/../src/lib/Controller/DashboardController.php';
    require __DIR__.'/../src/lib/Dashboard/LogManagerWidget.php';


    // -------------------------------------------------------------------
    /** Ověří tvrzení. @param bool $bOk Podmínka. @param string $sMessage Popis. @return void */
    function fnCheck(bool $bOk,string $sMessage): void {
        if (!$bOk) throw new RuntimeException($sMessage);
    }

    $sDir=sys_get_temp_dir().'/hc-widget-'.bin2hex(random_bytes(6));
    mkdir($sDir,0700);
    $sPath=$sDir.'/nextcloud.log';
    $sCustom=$sDir.'/custom log.json';
    try {
        $oContext=new \OCP\AppFramework\Bootstrap\IRegistrationContext();
        (new Application())->register($oContext);
        fnCheck($oContext->aWidgets === [LogManagerWidget::class],'widget registration');
        fnCheck($oContext->aNotifiers === [\OCA\HcHclogmanager\Notification\Notifier::class],'notifier registration');
        $oUser = new class {
            // -------------------------------------------------------------------
            /** Vrátí UID běžného účtu. @return string UID. */
            public function getUID(): string { return 'user'; }
        };
        $oAdmin = new class {
            // -------------------------------------------------------------------
            /** Vrátí UID správce. @return string UID. */
            public function getUID(): string { return 'admin'; }
        };
        $oSession=new IUserSession($oUser);
        $oGroups=new IGroupManager();
        $oConfig=new IConfig(['datadirectory'=>$sDir]);
        $oWidget=new LogManagerWidget($oSession,$oGroups,new IURLGenerator());
        $oController=new DashboardController(new IRequest(),$oConfig,$oSession,$oGroups);
        fnCheck(!$oWidget->isEnabled() && $oWidget->getUrl()===null,'non-admin widget hidden');
        $oWidget->load();
        fnCheck(Util::$aAssets===[],'non-admin assets not loaded');
        $oDenied=$oController->summary();
        fnCheck($oDenied->nStatus===403 && $oDenied->aData===['error'=>'Forbidden'] && $oConfig->nReads===0,'non-admin API denied before config read');
        fnCheck($oDenied->aHeaders['Cache-Control']==='no-store, private','private denied response');
        $oSession->oUser=null;
        fnCheck(!$oWidget->isEnabled() && $oController->summary()->nStatus===403,'anonymous denied');
        $oSession->oUser=$oAdmin;
        fnCheck($oWidget->isEnabled() && $oWidget->getId()==='hc_hclogmanager' && $oWidget->getUrl()!==null,'admin widget');
        fnCheck(str_ends_with($oWidget->getIconUrl(),'/img/app.svg'),'shared app icon');
        $oWidget->load();
        fnCheck(Util::$aAssets===['js/dashboard','css/dashboard'],'native assets');
        $aSettings=DisplaySettings::DEFAULTS;
        $aSettings['levelsMask']=1;
        $aSettings['showCounts']=false;
        $aSettings['color3']='#123abc';
        $oConfig->sSettings=json_encode($aSettings,JSON_THROW_ON_ERROR);
        file_put_contents($sPath,"{\"level\":0}\n{\"level\":1}\n{\"level\":2}\n{\"level\":3,\"message\":\"SECRET\"}\n{\"level\":3}\n{\"level\":4}\nbad\n");
        $oResponse=$oController->summary();
        fnCheck($oResponse->nStatus===200 && $oResponse->aHeaders['Cache-Control']==='no-store, private','admin private summary');
        fnCheck($oResponse->aData['path']===$sPath && $oResponse->aData['size']===filesize($sPath),'default path and size');
        fnCheck($oResponse->aData['counts']===[1,1,1,2,1] && $oResponse->aData['skipped']===1,'all severities despite personal mask');
        fnCheck($oResponse->aData['colors'][3]==='#123abc','personal colors');
        fnCheck(!str_contains(json_encode($oResponse->aData,JSON_THROW_ON_ERROR),'SECRET') && !isset($oResponse->aData['rows']),'no message content');
        file_put_contents($sCustom,'');
        $oConfig->aSystem['logfile']=$sCustom;
        $oResponse=$oController->summary();
        fnCheck($oResponse->aData['path']===$sCustom && $oResponse->aData['counts']===[0,0,0,0,0] && $oResponse->aData['size']===0,'configured path, empty file');
        $oConfig->aSystem['log_type']='syslog';
        fnCheck($oController->summary()->nStatus===400,'non-file backend unsupported');
        $oConfig->aSystem['log_type']='file';
        $oConfig->aSystem['logfile']=$sCustom.'.absent';
        fnCheck($oController->summary()->nStatus===409,'missing file fails safely');
        $oConfig->aSystem['logfile']=$sPath;
        fnCheck($oController->summary('invalid')->nStatus===409,'invalid cursor rejected');
        // Větší soubor: skutečný čtečí mechanismus musí pokračovat ve stejném snímku.
        $sLine=json_encode(['level'=>3,'message'=>str_repeat('x',100000)],JSON_THROW_ON_ERROR)."\n";
        file_put_contents($sPath,str_repeat($sLine,100));
        $oFirst=$oController->summary();
        fnCheck($oFirst->aData['next']!=='' && $oFirst->aData['counts'][3]<100,'bounded first block');
        $oSecond=$oController->summary($oFirst->aData['next']);
        fnCheck($oSecond->aData['next']==='' && $oFirst->aData['counts'][3]+$oSecond->aData['counts'][3]===100,'same snapshot continuation');
        fnCheck(!isset($oSecond->aData['colors']),'settings are only read in first block');
        echo "PASS: conditional admin widget, private read-only API, configured/default path, counts, colors, empty/unavailable log, bounded scan\n";
    } finally {
        if (is_file($sPath)) unlink($sPath);
        if (is_file($sCustom)) unlink($sCustom);
        rmdir($sDir);
    }
}
