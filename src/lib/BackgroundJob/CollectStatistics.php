<?php
/** Pravidelný sběr historie a retence. Předpony: o objekt, a pole, s text.
 * 2026-12-20 / 1.0.14: pětiminutový interval.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\BackgroundJob;

use OCP\BackgroundJob\TimedJob;
use OCP\AppFramework\Utility\ITimeFactory;
use OCA\HcHclogmanager\Service\Statistics;
use OCA\HcHclogmanager\Service\CleanupPolicy;

final class CollectStatistics extends TimedJob {
    // -------------------------------------------------------------------
    /** @param ITimeFactory $oTime Povinný čas Nextcloudu. @param Statistics $oStats Historie. @param CleanupPolicy $oPolicy Retence. */
    public function __construct(ITimeFactory $oTime,private Statistics $oStats,private CleanupPolicy $oPolicy) {
        parent::__construct($oTime);
        $this->setInterval(300);
    }

    // -------------------------------------------------------------------
    /** Sběr v jedné dávce a údržba záloh. @param mixed $argument Argument cronu. @return void */
    protected function run($argument): void {
        try {
            $this->oStats->locked(function(): void {
                $sPath=$this->oStats->path();
                $this->oStats->collect($sPath);
                $this->oPolicy->maintain($sPath);
            });
        } catch (\RuntimeException $oError) {
            // Nedostupný log či souběh: další plánovaný běh; bez samovolného zahlcování logu.
        }
    }
}
