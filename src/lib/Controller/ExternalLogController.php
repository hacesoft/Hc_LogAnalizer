<?php
/**
 * Externí logování: správcovské API bez zpřístupnění tajemství.
 * Předpony: o objekt, fn funkce, s text.
 * 2026-12-23 / 1.2.0: první verze.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Controller;

use OCA\HcHclogmanager\AppInfo\Application;
use OCA\HcHclogmanager\Service\ExternalLogForwarder;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\IRequest;
use OCP\IUserSession;
use OCP\IGroupManager;

final class ExternalLogController extends Controller {
    // -------------------------------------------------------------------
    /** @param IRequest $oRequest Požadavek. @param IUserSession $oSession Relace. @param IGroupManager $oGroups Správci. @param ExternalLogForwarder $oForward Služba. @param ITimeFactory $oTime Čas. */
    public function __construct(IRequest $oRequest,private IUserSession $oSession,private IGroupManager $oGroups,
        private ExternalLogForwarder $oForward,private ITimeFactory $oTime) {parent::__construct(Application::APP_ID,$oRequest);}


    // -------------------------------------------------------------------
    /** Povolené operace aktivního správce s bezpečnou chybou. @param callable $fnAction Operace. @return DataResponse Odpověď. */
    private function admin(callable $fnAction): DataResponse {
        $oUser=$this->oSession->getUser();
        if (!$oUser || !$oUser->isEnabled() || !$this->oGroups->isAdmin($oUser->getUID())) return new DataResponse(['error'=>'Forbidden'],403);
        try {$oResponse=new DataResponse($fnAction());}
        catch (\InvalidArgumentException) {$oResponse=new DataResponse(['error'=>'Invalid external logging settings.'],400);}
        catch (\Throwable $oError) {
            $sError=in_array($oError->getMessage(),['Confirm forwarding detailed logs.','Disable external logging before changing destination.',
                'Drain or discard the pending queue before changing destination.','Complete statistics collection before enabling external logging.',
                'Wait before sending another test.','Disable external logging before discarding the queue.','Statistics collection already running.'],true)
                ?$oError->getMessage():'External logging unavailable.';
            $oResponse=new DataResponse(['error'=>$sError],409);
        }
        $oResponse->addHeader('Cache-Control','no-store, private');return $oResponse;
    }


    // -------------------------------------------------------------------
    /** Načte profil a stav. @return DataResponse Odpověď. */
    public function settings(): DataResponse {return $this->admin(fn()=>$this->oForward->get());}


    // -------------------------------------------------------------------
    /** Uloží nastavení. @param array $values Profil. @param string $secret Hlavička. @param bool $removeSecret Odstranění. @param bool $confirmed Souhlas. @param bool $movePending Výslovná změna cíle fronty. @return DataResponse */
    public function save(array $values=[],string $secret='',bool $removeSecret=false,bool $confirmed=false,bool $movePending=false): DataResponse {
        return $this->admin(fn()=>$this->oForward->save($values,$secret,$removeSecret,$confirmed,$movePending));
    }


    // -------------------------------------------------------------------
    /** Test uloženého cíle. @return DataResponse */
    public function test(): DataResponse {return $this->admin(fn()=>$this->oForward->test($this->oTime->getTime()));}


    // -------------------------------------------------------------------
    /** Zahodí vypnutou frontu s potvrzením. @param bool $confirmed Souhlas. @return DataResponse */
    public function purge(bool $confirmed=false): DataResponse {return $this->admin(fn()=>$this->oForward->purge($confirmed));}
}
