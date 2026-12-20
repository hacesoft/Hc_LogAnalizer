<?php
/** Čtecí API s výchozí ochranou admin/CSRF. Předpony: o objekt, a pole, s text, n číslo. 2026-12-18 / 1.0.0: čtecí API.
 * 2026-12-18 / 1.0.2: admin-only osobní předvolby zobrazení.
 * 2026-12-18 / 1.0.3: admin-only počty platných zpráv v logu. 
 * 2026-12-20 / 1.0.14: transakční historie a retence před/po čištění.
 * 2026-12-18 / 1.0.6: počty podle filtrů a rozšířené časové předvolby. */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Controller;

use OCA\HcHclogmanager\AppInfo\Application;
use OCA\HcHclogmanager\Service\LogReader;
use OCA\HcHclogmanager\Service\DisplaySettings;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;
use OCP\IConfig;
use OCP\IUserSession;
use OCP\IGroupManager;
use OCP\App\IAppManager;

final class LogController extends Controller {
    // -------------------------------------------------------------------
    /**
     * @param IRequest $oRequest Požadavek.
     * @param IConfig $oConfig Systémová konfigurace.
     * @param IUserSession $oSession Relace.
     * @param IGroupManager $oGroups Oprávnění.
     * @param IAppManager $oApps Aktivní aplikace.
     * @param \OCA\HcHclogmanager\Service\Statistics $oStats Historie.
     * @param \OCA\HcHclogmanager\Service\CleanupPolicy $oPolicy Politika záloh.
     */
    public function __construct(IRequest $oRequest, private IConfig $oConfig, private IUserSession $oSession, private IGroupManager $oGroups, private IAppManager $oApps, private \OCA\HcHclogmanager\Service\Statistics $oStats, private \OCA\HcHclogmanager\Service\CleanupPolicy $oPolicy) {
        parent::__construct(Application::APP_ID, $oRequest);
    }

    // -------------------------------------------------------------------
    /**
     * Vrátí omezenou stránku aktivního souborového logu. Nic nezapisuje.
     * @param array $filters Filtry.
     * @param string $cursor Pozice v logu.
     * @return DataResponse JSON bez cache.
     */
    public function page(array $filters = [], string $cursor = ''): DataResponse {
        $oUser = $this->oSession->getUser();
        if ($oUser === null || !$this->oGroups->isAdmin($oUser->getUID())) {
            return new DataResponse(['error' => 'Forbidden'], 403);
        }
        if ($this->oConfig->getSystemValue('log_type', 'file') !== 'file') {
            return new DataResponse(['error' => 'File logging is required.'], 400);
        }
        $sDefault = rtrim((string)$this->oConfig->getSystemValue('datadirectory', ''), '/') . '/nextcloud.log';
        $sPath = (string)$this->oConfig->getSystemValue('logfile', $sDefault);
        try {
            $aData = (new LogReader())->page($sPath, $filters, $cursor);
            if ($cursor === '') {
                $aData['apps'] = array_values($this->oApps->getEnabledApps());
            }
            $oResponse = new DataResponse($aData);
        } catch (\InvalidArgumentException $oError) {
            $oResponse = new DataResponse(['error' => $oError->getMessage()], 400);
        } catch (\RuntimeException $oError) {
            $oResponse = new DataResponse(['error' => $oError->getMessage()], 409);
        }
        $oResponse->addHeader('Cache-Control', 'no-store, private');
        return $oResponse;
    }

    // -------------------------------------------------------------------
    /**
     * Vrátí dílčí statistiku úrovní pouze správci. Nepřijímá cestu od klienta.
     * @param string $cursor Navazující kurzor nebo prázdný řetězec.
     * @param array $filters Aktivní filtry mimo úroveň.
     * @return DataResponse Počty bez cache nebo odpovídající chyba.
     */
    public function counts(string $cursor = '', array $filters = []): DataResponse {
        $oUser = $this->oSession->getUser();
        if ($oUser === null || !$this->oGroups->isAdmin($oUser->getUID())) {
            return new DataResponse(['error' => 'Forbidden'], 403);
        }
        if ($this->oConfig->getSystemValue('log_type', 'file') !== 'file') {
            return new DataResponse(['error' => 'File logging is required.'], 400);
        }
        $sDefault = rtrim((string)$this->oConfig->getSystemValue('datadirectory', ''), '/') . '/nextcloud.log';
        $sPath = (string)$this->oConfig->getSystemValue('logfile', $sDefault);
        try {
            $oResponse = new DataResponse((new LogReader())->counts($sPath, $cursor, $filters));
        } catch (\InvalidArgumentException $oError) {
            $oResponse = new DataResponse(['error' => $oError->getMessage()], 400);
        } catch (\RuntimeException $oError) {
            $oResponse = new DataResponse(['error' => $oError->getMessage()], 409);
        }
        $oResponse->addHeader('Cache-Control', 'no-store, private');
        return $oResponse;
    }


    // -------------------------------------------------------------------
    /**
     * Načte předvolby pouze aktuálního správce (nikoli jiného účtu).
     * @param string $namespace Identifikátor nastavení Core.
     * @return DataResponse Osobní nastavení bez cache.
     */
    public function settings(string $namespace = Application::APP_ID): DataResponse {
        $oUser = $this->oSession->getUser();
        if ($oUser === null || !$this->oGroups->isAdmin($oUser->getUID())) {
            return new DataResponse(['error' => 'Forbidden'], 403);
        }
        if ($namespace !== Application::APP_ID) {
            return new DataResponse(['error' => 'Invalid display settings.'], 400);
        }
        $sStored = $this->oConfig->getUserValue($oUser->getUID(), Application::APP_ID, 'display_settings', '');
        $oResponse = new DataResponse(['values' => DisplaySettings::decode($sStored)]);
        $oResponse->addHeader('Cache-Control', 'no-store, private');
        return $oResponse;
    }

    // -------------------------------------------------------------------
    /**
     * Uloží ověřené předvolby do nativní konfigurace aktuálního správce.
     * @param string $namespace Identifikátor nastavení Core.
     * @param array $values Předvolby zobrazení.
     * @return DataResponse Uložené hodnoty, nebo 400/403; log nijak nemění.
     */
    public function saveSettings(string $namespace = Application::APP_ID, array $values = []): DataResponse {
        $oUser = $this->oSession->getUser();
        if ($oUser === null || !$this->oGroups->isAdmin($oUser->getUID())) {
            return new DataResponse(['error' => 'Forbidden'], 403);
        }
        if ($namespace !== Application::APP_ID) {
            return new DataResponse(['error' => 'Invalid display settings.'], 400);
        }
        try {
            $aValues = DisplaySettings::validate($values);
        } catch (\InvalidArgumentException $oError) {
            return new DataResponse(['error' => 'Invalid display settings.'], 400);
        }
        $this->oConfig->setUserValue($oUser->getUID(), Application::APP_ID, 'display_settings', json_encode($aValues, JSON_THROW_ON_ERROR));
        $oResponse = new DataResponse(['values' => $aValues]);
        $oResponse->addHeader('Cache-Control', 'no-store, private');
        return $oResponse;
    }
    

    // -------------------------------------------------------------------
    /**
     * Provede potvrzené čištění pouze pro správce s výchozí Nextcloud CSRF ochranou.
     * @param string $scope Rozsah mazání.
     * @param array $levels Úrovně pro režim levels.
     * @param string $backup Volba selektivní zálohy.
     * @param array $confirmed Tři výslovná potvrzení.
     * @param array $filters Aktivní filtry pouze pro režim filtered.
     * @param array $recordIds Identifikátory pouze pro režim selected.
     * @return DataResponse Výsledek bez cache nebo chyba.
     */
    public function cleanup(string $scope = '', array $levels = [], string $backup = '', array $confirmed = [], array $filters = [], array $recordIds = []): DataResponse {
        $oUser = $this->oSession->getUser();
        if ($oUser === null || !$this->oGroups->isAdmin($oUser->getUID())) return new DataResponse(['error'=>'Forbidden'],403);
        if ($this->oConfig->getSystemValue('log_type','file') !== 'file') return new DataResponse(['error'=>'File logging is required.'],400);
        if (!in_array($backup,['create','decline'],true) || ($confirmed['understand'] ?? false) !== true || ($confirmed['scope'] ?? false) !== true || ($confirmed['backup'] ?? false) !== true) return new DataResponse(['error'=>'Invalid filter.'],400);
        $sDefault = rtrim((string)$this->oConfig->getSystemValue('datadirectory',''),'/') . '/nextcloud.log';
        try {
            $sPath=(string)$this->oConfig->getSystemValue('logfile',$sDefault);
            $aResult=$this->oStats->locked(function() use ($sPath,$scope,$levels,$backup,$filters,$recordIds): array {
                $aResult=(new \OCA\HcHclogmanager\Service\LogCleanup())->clean($sPath,$scope,$levels,$backup==='create',$filters,$recordIds,
                    fn($hIn,$aBefore,$hOut,$aTarget,$sRecovery)=>$this->oStats->prepareReplacement($sPath,$hIn,$aBefore,$hOut,$aTarget,$sRecovery));
                if ($aResult['status']==='ok' && $aResult['removed']>0) {
                    try {
                        $this->oStats->collect($sPath);
                        $aRetention=$this->oPolicy->maintain($sPath);
                        $aResult['retentionWarning']=($aResult['retentionWarning'] ?? false) || $aRetention['retentionWarning'];
                        $aResult+=$aRetention;
                    } catch (\Throwable) { $aResult['retentionWarning']=true; }
                }
                return $aResult;
            });
            $oResponse = new DataResponse($aResult, $aResult['status'] === 'interrupted' ? 409 : 200);
        } catch (\InvalidArgumentException $oError) {
            $oResponse = new DataResponse(['error'=>$oError->getMessage()],400);
        } catch (\RuntimeException $oError) {
            $oResponse = new DataResponse(['error'=>$oError->getMessage()],409);
        } catch (\Throwable) {
            $oResponse = new DataResponse(['error'=>'Statistics unavailable.'],409);
        }
        $oResponse->addHeader('Cache-Control', 'no-store, private');
        return $oResponse;
    }
}
