<?php
/** Správcovské API historie a globální politiky mazání.
 * Předpony: o objekt, a pole, s text, b bool, n číslo, fn funkce.
 * 2026-12-20 / 1.0.14: první verze.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Controller;

use OCA\HcHclogmanager\AppInfo\Application;
use OCA\HcHclogmanager\Service\Statistics;
use OCA\HcHclogmanager\Service\CleanupPolicy;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;
use OCP\IUserSession;
use OCP\IGroupManager;

final class StatisticsController extends Controller {
    // -------------------------------------------------------------------
    /** @param IRequest $oRequest Požadavek. @param IUserSession $oSession Relace. @param IGroupManager $oGroups Oprávnění. @param Statistics $oStats Historie. @param CleanupPolicy $oPolicy Politika. */
    public function __construct(IRequest $oRequest,private IUserSession $oSession,private IGroupManager $oGroups,private Statistics $oStats,private CleanupPolicy $oPolicy) {
        parent::__construct(Application::APP_ID,$oRequest);
    }

    // -------------------------------------------------------------------
    /** Ověří správce a vrátí necachovaný výsledek; výchozí CSRF zůstává. @param callable $fnAction Akce. @return DataResponse */
    private function admin(callable $fnAction): DataResponse {
        $oUser=$this->oSession->getUser();
        if (!$oUser || !$this->oGroups->isAdmin($oUser->getUID())) return new DataResponse(['error'=>'Forbidden'],403);
        try { $oResponse=new DataResponse($fnAction()); }
        catch (\InvalidArgumentException) { $oResponse=new DataResponse(['error'=>'Invalid filter.'],400); }
        catch (\Throwable) { $oResponse=new DataResponse(['error'=>'Statistics unavailable.'],409); }
        $oResponse->addHeader('Cache-Control','no-store, private');
        return $oResponse;
    }

    // -------------------------------------------------------------------
    /** Načte uložené statistiky, i bez dostupného logu. @param string $from První UTC den. @param string $to Poslední UTC den. @return DataResponse */
    public function history(string $from,string $to): DataResponse { return $this->admin(fn()=>$this->oStats->history($from,$to)); }

    // -------------------------------------------------------------------
    /** Spustí omezenou dávku sběru. @return DataResponse */
    public function collect(): DataResponse {
        return $this->admin(function(): array {
            return $this->oStats->locked(function(): array {
                $aState=$this->oStats->collect($this->oStats->path());
                return ['updated'=>$aState['updated'],'remaining'=>$aState['remaining']];
            });
        });
    }

    // -------------------------------------------------------------------
    /** Zapíše poznámku. @param string $day Datum. @param string $note Text. @return DataResponse */
    public function note(string $day,string $note): DataResponse {
        return $this->admin(function() use ($day,$note): array { $this->oStats->note($day,$note); return ['ok'=>true]; });
    }

    // -------------------------------------------------------------------
    /** Vrátí globální politiku. @return DataResponse */
    public function policy(): DataResponse { return $this->admin(fn()=>$this->oPolicy->get()); }

    // -------------------------------------------------------------------
    /** Uloží globální politiku a provede retenci. @param bool $backup Výchozí záloha. @param int $limit Maximum. @return DataResponse */
    public function savePolicy(bool $backup,int $limit): DataResponse {
        return $this->admin(fn()=>$this->oStats->locked(function() use ($backup,$limit): array {
            $aPolicy=$this->oPolicy->save($backup,$limit);
            try { $aPolicy+=$this->oPolicy->maintain($this->oStats->path()); }
            catch (\Throwable) { $aPolicy['retentionWarning']=true; }
            return $aPolicy;
        }));
    }
}
