<?php
/**
 * Správcovský přehled cronu bez změn registru a bez argumentů úloh.
 * Předpony: o objekt. 2026-12-23 / 1.2.1: první verze.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Controller;

use OCA\HcHclogmanager\AppInfo\Application;
use OCA\HcHclogmanager\Service\BackgroundJobOverview;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;
use OCP\IUserSession;
use OCP\IGroupManager;

final class BackgroundJobsController extends Controller {
    // -------------------------------------------------------------------
    /** @param IRequest $oRequest Požadavek. @param IUserSession $oSession Relace. @param IGroupManager $oGroups Oprávnění. @param BackgroundJobOverview $oOverview Služba. */
    public function __construct(IRequest $oRequest,private IUserSession $oSession,private IGroupManager $oGroups,private BackgroundJobOverview $oOverview) {
        parent::__construct(Application::APP_ID,$oRequest);
    }


    // -------------------------------------------------------------------
    /**
     * Vrací pouze čtecí stránku pro aktivního správce s výchozí ochranou CSRF.
     * @param string $search Třída/ID. @param string $app Aplikace. @param string $status Stav.
     * @param string $sort Řazení. @param string $direction Směr. @param int $page Stránka.
     * @return DataResponse Necachovaná odpověď.
     */
    public function overview(string $search='',string $app='',string $status='',string $sort='class',string $direction='ASC',int $page=0): DataResponse {
        $oUser=$this->oSession->getUser();
        if (!$oUser || !$oUser->isEnabled() || !$this->oGroups->isAdmin($oUser->getUID())) {
            $oResponse=new DataResponse(['error'=>'Forbidden'],403);
        } else {
            try {$oResponse=new DataResponse($this->oOverview->page($search,$app,$status,$sort,$direction,$page));}
            catch (\InvalidArgumentException) {$oResponse=new DataResponse(['error'=>'Invalid filter.'],400);}
            catch (\Throwable) {$oResponse=new DataResponse(['error'=>'Background jobs unavailable.'],409);}
        }
        $oResponse->addHeader('Cache-Control','no-store, private');
        return $oResponse;
    }
}
