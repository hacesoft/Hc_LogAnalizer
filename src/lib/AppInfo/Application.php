<?php
/**
 * Registrace navigace pouze pro skutečné správce.
 * Předpony: o objekt, s řetězec.
 * 2026-12-18 / 1.0.0: první verze.
 * 2026-12-20 / 1.0.11: podmíněná registrace Dashboard widgetu.
 * 2026-12-22 / 1.0.24: registrace nativních notifikací.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\AppInfo;

use OCA\HcHclogmanager\Dashboard\LogManagerWidget;
use OCA\HcHclogmanager\Notification\Notifier;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\INavigationManager;
use OCP\IGroupManager;
use OCP\IUserSession;
use OCP\IURLGenerator;

final class Application extends App implements IBootstrap {
    public const APP_ID = 'hc_hclogmanager';

    // -------------------------------------------------------------------
    /** Inicializuje aplikaci; bez parametrů, bez zápisu uživatelských dat. */
    public function __construct() {
        parent::__construct(self::APP_ID);
    }


    // -------------------------------------------------------------------
    /** Zaregistruje Dashboard widget bez DB služeb. @param IRegistrationContext $oContext Kontext. @return void */
    public function register(IRegistrationContext $oContext): void {
        $oContext->registerDashboardWidget(LogManagerWidget::class);
        $oContext->registerNotifierService(Notifier::class);
    }


    // -------------------------------------------------------------------
    /** Přidá navigaci správce. @param IBootContext $oContext Kontext. @return void */
    public function boot(IBootContext $oContext): void {
        $oContext->injectFn([$this, 'registerNavigation']);
    }


    // -------------------------------------------------------------------
    /**
     * Registruje odkaz v navigaci pouze správci.
     * @param INavigationManager $oNavigation Správce navigace.
     * @param IUserSession $oSession Aktuální relace.
     * @param IGroupManager $oGroups Kontrola administrátora.
     * @param IURLGenerator $oUrls Generátor interních URL.
     * @return void
     */
    public function registerNavigation(INavigationManager $oNavigation, IUserSession $oSession, IGroupManager $oGroups, IURLGenerator $oUrls): void {
        $oUser = $oSession->getUser();
        if ($oUser === null || !$oGroups->isAdmin($oUser->getUID())) {
            return;
        }
        $oNavigation->add([
            'id' => self::APP_ID,
            'order' => 80,
            'href' => $oUrls->linkToRoute(self::APP_ID . '.page.index'),
            'icon' => $oUrls->imagePath(self::APP_ID, 'app.svg'),
            'name' => 'Hc LogManager',
        ]);
    }
}
