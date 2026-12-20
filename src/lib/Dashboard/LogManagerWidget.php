<?php
/**
 * Registrace administrátorského informačního widgetu na Nextcloud Dashboardu.
 * Předpony: o objekt.
 * 2026-12-20 / 1.0.11: první verze.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Dashboard;

use OCA\HcHclogmanager\AppInfo\Application;
use OCP\Dashboard\IConditionalWidget;
use OCP\Dashboard\IIconWidget;
use OCP\IGroupManager;
use OCP\IUserSession;
use OCP\IURLGenerator;
use OCP\Util;

final class LogManagerWidget implements IConditionalWidget, IIconWidget {
    // -------------------------------------------------------------------
    /**
     * Přijme služby pro kontrolu správce a interní odkazy; bez I/O.
     * @param IUserSession $oSession Aktuální relace.
     * @param IGroupManager $oGroups Kontrola správce.
     * @param IURLGenerator $oUrls Generátor interních URL.
     */
    public function __construct(private IUserSession $oSession, private IGroupManager $oGroups, private IURLGenerator $oUrls) {}


    // -------------------------------------------------------------------
    /** Zpřístupní widget pouze skutečnému správci. @return bool Oprávnění aktuální relace. */
    public function isEnabled(): bool {
        $oUser = $this->oSession->getUser();
        return $oUser !== null && $this->oGroups->isAdmin($oUser->getUID());
    }


    // -------------------------------------------------------------------
    /** Vrátí stabilní identifikátor Dashboardu. @return string Identifikátor. */
    public function getId(): string {
        return Application::APP_ID;
    }


    // -------------------------------------------------------------------
    /** Vrátí název aplikace nezávislý na jazyce. @return string Název. */
    public function getTitle(): string {
        return 'Hc LogManager';
    }


    // -------------------------------------------------------------------
    /** Vrátí pořadí ve výchozí nabídce. @return int Pořadí. */
    public function getOrder(): int {
        return 80;
    }


    // -------------------------------------------------------------------
    /** Vrátí třídu ikony. @return string CSS třída. */
    public function getIconClass(): string {
        return 'icon-hc-logmanager-dashboard';
    }


    // -------------------------------------------------------------------
    /** Vrátí absolutní URL jednotné ikony aplikace. @return string URL. */
    public function getIconUrl(): string {
        return $this->oUrls->getAbsoluteURL($this->oUrls->imagePath(Application::APP_ID, 'app.svg'));
    }


    // -------------------------------------------------------------------
    /** Vrátí odkaz do aplikace pro správce. @return string|null Interní URL nebo null. */
    public function getUrl(): ?string {
        return $this->isEnabled() ? $this->oUrls->linkToRoute(Application::APP_ID . '.page.index') : null;
    }


    // -------------------------------------------------------------------
    /** Načte prostředky widgetu pouze správci; nevytváří zápisy do logu. @return void */
    public function load(): void {
        if (!$this->isEnabled()) return;
        Util::addScript(Application::APP_ID, 'dashboard');
        Util::addStyle(Application::APP_ID, 'dashboard');
    }
}
