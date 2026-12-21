<?php
/** Stránka správce. Předpony: o objekt, s řetězec, a pole. 2026-12-18 / 1.0.0: první verze. 2026-12-21 / 1.0.18: upřesnění dokumentace. */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Controller;

use OCA\HcHclogmanager\AppInfo\Application;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Http\DataResponse;
use OCP\IUserSession;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\App\IAppManager;

final class PageController extends Controller {
    // -------------------------------------------------------------------
    /**
     * Inicializuje kontroler.
     * @param IRequest $oRequest HTTP požadavek.
     * @param IAppManager $oApps Metadata aplikací.
     * @param IUserSession $oSession Aktuální relace.
     * @param IGroupManager $oGroups Kontrola správce.
     */
    public function __construct(IRequest $oRequest, private IAppManager $oApps, private IUserSession $oSession, private IGroupManager $oGroups) {
        parent::__construct(Application::APP_ID, $oRequest);
    }

    // -------------------------------------------------------------------
    /**
     * Vrátí pouze administrátorskou stránku (výchozí kontrola Nextcloudu).
     * Nemění data; vyžaduje relaci skutečného správce.
     * @return TemplateResponse|DataResponse Šablona nebo odmítnutí přístupu.
     */
    #[NoCSRFRequired]
    public function index(): TemplateResponse|DataResponse {
        $oUser = $this->oSession->getUser();
        if ($oUser === null || !$this->oGroups->isAdmin($oUser->getUID())) {
            return new DataResponse(['error' => 'Forbidden'], 403);
        }
        $aManifest = json_decode((string)file_get_contents(dirname(__DIR__, 2) . '/appinfo/hc_shared_app_core.json'), true);
        return new TemplateResponse(Application::APP_ID, 'main', [
            'version' => $this->oApps->getAppVersion(Application::APP_ID),
            'coreVersion' => $aManifest['requiredVersion'],
            'coreEnabled' => $this->oApps->isEnabledForUser('hc_shared_app_core'),
        ]);
    }
}
