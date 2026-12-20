<?php
/**
 * Čtecí statistika aktivního souborového logu pro Dashboard.
 * Předpony: o objekt, a pole, s řetězec, n číslo.
 * 2026-12-20 / 1.0.11: stránkované počty, cesta a barevnost; pouze správce.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Controller;

use OCA\HcHclogmanager\AppInfo\Application;
use OCA\HcHclogmanager\Service\DisplaySettings;
use OCA\HcHclogmanager\Service\LogReader;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\IConfig;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IUserSession;

final class DashboardController extends Controller {
    // -------------------------------------------------------------------
    /**
     * Přijme závislosti; bez zápisu uživatelských dat.
     * @param IRequest $oRequest HTTP požadavek.
     * @param IConfig $oConfig Systémová konfigurace.
     * @param IUserSession $oSession Aktuální relace.
     * @param IGroupManager $oGroups Kontrola správce.
     */
    public function __construct(IRequest $oRequest, private IConfig $oConfig, private IUserSession $oSession, private IGroupManager $oGroups) {
        parent::__construct(Application::APP_ID, $oRequest);
    }


    // -------------------------------------------------------------------
    /**
     * Sestaví odpověď, kterou nesmí ukládat prohlížeč ani sdílená cache.
     * @param array $aData Statistika nebo chyba.
     * @param int $nStatus HTTP stav.
     * @return DataResponse JSON bez cache.
     */
    private function response(array $aData, int $nStatus = 200): DataResponse {
        $oResponse = new DataResponse($aData, $nStatus);
        $oResponse->addHeader('Cache-Control', 'no-store, private');
        return $oResponse;
    }


    // -------------------------------------------------------------------
    /**
     * Vrátí omezený blok statistik celého logu, bez zpráv a uživatelských údajů.
     * Kontrola správce před čtením konfigurace, standardní Nextcloud CSRF ochrana.
     * Cestu ani filtr nepřebírá od klienta; používá stejný čtecí mechanismus jako hlavní aplikace.
     * @param string $cursor Kurzor stejného snímku nebo prázdný řetězec.
     * @return DataResponse Dílčí statistika, konfigurace cest a barev nebo chyba.
     */
    public function summary(string $cursor = ''): DataResponse {
        $oUser = $this->oSession->getUser();
        if ($oUser === null || !$this->oGroups->isAdmin($oUser->getUID())) {
            return $this->response(['error' => 'Forbidden'], 403);
        }
        if ($this->oConfig->getSystemValue('log_type', 'file') !== 'file') {
            return $this->response(['error' => 'File logging is required.'], 400);
        }
        $sDefault = rtrim((string)$this->oConfig->getSystemValue('datadirectory', ''), '/') . '/nextcloud.log';
        $sPath = (string)$this->oConfig->getSystemValue('logfile', $sDefault);
        try {
            $aData = (new LogReader())->counts($sPath, $cursor);
            $aData['path'] = $sPath;
            if ($cursor === '') {
                $sStored = $this->oConfig->getUserValue($oUser->getUID(), Application::APP_ID, 'display_settings', '');
                $aSettings = DisplaySettings::decode($sStored);
                $aData['colors'] = [];
                for ($nLevel = 0; $nLevel < 5; ++$nLevel) {
                    $aData['colors'][] = $aSettings['color' . $nLevel];
                }
            }
            return $this->response($aData);
        } catch (\InvalidArgumentException $oError) {
            return $this->response(['error' => $oError->getMessage()], 400);
        } catch (\RuntimeException $oError) {
            return $this->response(['error' => $oError->getMessage()], 409);
        }
    }
}
