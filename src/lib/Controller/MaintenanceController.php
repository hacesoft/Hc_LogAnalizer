<?php
/**
 * Globální plánování pouze pro skutečné správce; výchozí Nextcloud CSRF.
 * Předpony: o objekt, a pole, s text, n číslo, b bool, fn funkce.
 * 2026-12-21 / 1.0.23: API s revizemi a výslovným potvrzením.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Controller;

use OCA\HcHclogmanager\AppInfo\Application;
use OCA\HcHclogmanager\Service\MaintenancePlans;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;
use OCP\IUserSession;
use OCP\IGroupManager;
use OCP\AppFramework\Utility\ITimeFactory;

final class MaintenanceController extends Controller {

    // -------------------------------------------------------------------
    /**
     * Inicializuje administrační API.
     * @param IRequest $oRequest Požadavek.
     * @param IUserSession $oSession Aktuální uživatel.
     * @param IGroupManager $oGroups Kontrola správce.
     * @param MaintenancePlans $oPlans Služba plánů.
     * @param ITimeFactory $oTime Čas serveru.
     */
    public function __construct(IRequest $oRequest,private IUserSession $oSession,private IGroupManager $oGroups,
        private MaintenancePlans $oPlans,private ITimeFactory $oTime) {
        parent::__construct(Application::APP_ID,$oRequest);
    }


    // -------------------------------------------------------------------
    /**
     * Ověří aktivního správce a nevrací soukromé podrobnosti chyb.
     * @param callable $fnAction Povolená operace.
     * @return DataResponse Necachovaná odpověď.
     */
    private function admin(callable $fnAction): DataResponse {
        $oUser = $this->oSession->getUser();
        if (!$oUser || !$oUser->isEnabled() || !$this->oGroups->isAdmin($oUser->getUID())) return new DataResponse(['error'=>'Forbidden'],403);
        try { $oResponse = new DataResponse($fnAction()); }
        catch (\InvalidArgumentException) { $oResponse = new DataResponse(['error'=>'Invalid maintenance plan.'],400); }
        catch (\Throwable $oError) {
            $sError = in_array($oError->getMessage(),['Maintenance plans changed. Refresh.','Statistics collection already running.'],true) ? $oError->getMessage() : 'Maintenance unavailable.';
            $oResponse = new DataResponse(['error'=>$sError],409);
        }
        $oResponse->addHeader('Cache-Control','no-store, private');
        return $oResponse;
    }


    // -------------------------------------------------------------------
    /** Načte globální plány. @return DataResponse Seznam. */
    public function plans(): DataResponse { return $this->admin(fn() => $this->oPlans->get()); }


    // -------------------------------------------------------------------
    /**
     * Uloží nový či stávající plán.
     * @param string $id ID nebo prázdné.
     * @param int $revision Revize.
     * @param array $values Konfigurace.
     * @param bool $confirmed Souhlas s automatickým mazáním.
     * @return DataResponse Seznam.
     */
    public function save(string $id='',int $revision=0,array $values=[],bool $confirmed=false): DataResponse {
        return $this->admin(fn() => $this->oPlans->save($id,$revision,$values,$confirmed,$this->oTime->getTime()));
    }


    // -------------------------------------------------------------------
    /**
     * Smaže jen plán, ne jeho výstupy.
     * @param string $id ID plánu.
     * @param int $revision Revize.
     * @return DataResponse Seznam.
     */
    public function remove(string $id='',int $revision=0): DataResponse {
        return $this->admin(fn() => $this->oPlans->remove($id,$revision));
    }
}
