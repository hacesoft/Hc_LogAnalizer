<?php
/**
 * API pouze pro vlastní konfiguraci skutečného správce, s výchozí Nextcloud CSRF.
 * Předpony: a pole, s řetězec, b bool, o objekt, fn funkce.
 * 2026-12-21 / 1.0.18: první verze.
 * 2026-12-22 / 1.0.24: nativní profily a test.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Controller;

use OCA\HcHclogmanager\AppInfo\Application;
use OCA\HcHclogmanager\Service\Notifications;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;
use OCP\IUserSession;
use OCP\IGroupManager;

final class NotificationController extends Controller {
    // -------------------------------------------------------------------
    /**
     * Inicializuje správcovský kontroler.
     * @param IRequest $oRequest HTTP požadavek.
     * @param IUserSession $oSession Aktuální relace.
     * @param IGroupManager $oGroups Oprávnění.
     * @param Notifications $oNotifications Osobní profily.
     */
    public function __construct(IRequest $oRequest, private IUserSession $oSession,
        private IGroupManager $oGroups, private Notifications $oNotifications) {
        parent::__construct(Application::APP_ID, $oRequest);
    }


    // -------------------------------------------------------------------
    /**
     * Vykoná akci pouze pro účet správce z relace. Nezveřejňuje interní chyby.
     * @param callable $fnAction Povolená operace s UID.
     * @return DataResponse Necachovaná odpověď.
     */
    private function admin(callable $fnAction): DataResponse {
        $oUser = $this->oSession->getUser();
        if ($oUser === null || !$oUser->isEnabled() || !$this->oGroups->isAdmin($oUser->getUID())) {
            return new DataResponse(['error' => 'Forbidden'], 403);
        }
        try {
            $oResponse = new DataResponse($fnAction($oUser->getUID()));
        } catch (\InvalidArgumentException) {
            $oResponse = new DataResponse(['error' => 'Invalid notification settings.'], 400);
        } catch (\Throwable $oError) {
            // Pouze pevné aplikační hlášky, nikoli vzdálené URL, token nebo chyby DB.
            $aSafe = ['Notifications busy. Try again.', 'Complete statistics collection before enabling notifications.',
                'Wait before sending another test.'];
            $sError = in_array($oError->getMessage(), $aSafe, true) ? $oError->getMessage() : 'Notifications unavailable.';
            $oResponse = new DataResponse(['error' => $sError], 409);
        }
        $oResponse->addHeader('Cache-Control', 'no-store, private');
        return $oResponse;
    }


    // -------------------------------------------------------------------
    /**
     * Načte uložené nastavení právě přihlášeného správce.
     * @return DataResponse Bez tajného tokenu.
     */
    public function settings(): DataResponse {
        return $this->admin(fn(string $sUid): array => $this->oNotifications->get($sUid));
    }


    // -------------------------------------------------------------------
    /**
     * Zapíše osobní nastavení. Neumožňuje zadání cizího UID.
     * @param array $values Nastavení z formuláře.
     * @param string $token Volitelný nový token.
     * @param bool $removeToken Výslovné odstranění uloženého tokenu.
     * @return DataResponse Nastavení bez tajných hodnot.
     */
    public function save(array $values = [], string $token = '', bool $removeToken = false): DataResponse {
        return $this->admin(fn(string $sUid): array => $this->oNotifications->save($sUid, $values, $token, $removeToken));
    }


    // -------------------------------------------------------------------
    /**
     * Odešle test výhradně na uložený cíl aktuálního správce.
     * @return DataResponse Úspěšnost HTTP přijetí.
     */
    public function test(): DataResponse {
        return $this->admin(fn(string $sUid): array => $this->oNotifications->test($sUid));
    }

    // -------------------------------------------------------------------
    /** Načte osobní nativní profil. @return DataResponse Bez citlivých údajů. */
    public function nativeSettings(): DataResponse {
        return $this->admin(fn(string $sUid): array => $this->oNotifications->get($sUid, 'native'));
    }


    // -------------------------------------------------------------------
    /**
     * Uloží osobní nativní profil bez externího cíle.
     * @param array $values Nastavení z formuláře.
     * @return DataResponse Uložený profil.
     */
    public function nativeSave(array $values = []): DataResponse {
        return $this->admin(fn(string $sUid): array => $this->oNotifications->save($sUid, $values, '', false, 'native'));
    }


    // -------------------------------------------------------------------
    /** Odešle test aktuálnímu správci do zvonečku. @return DataResponse Výsledek přijetí. */
    public function nativeTest(): DataResponse {
        return $this->admin(fn(string $sUid): array => $this->oNotifications->test($sUid, 'native'));
    }
}
