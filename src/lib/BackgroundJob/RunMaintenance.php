<?php
/**
 * Pravidelná kontrola splatných plánů, nejvýše jeden na běh.
 * Předpony: o objekt.
 * 2026-12-21 / 1.0.23: serverová automatická údržba.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\BackgroundJob;

use OCP\BackgroundJob\TimedJob;
use OCP\AppFramework\Utility\ITimeFactory;
use OCA\HcHclogmanager\Service\MaintenancePlans;

final class RunMaintenance extends TimedJob {

    // -------------------------------------------------------------------
    /**
     * Minimální interval, nezávislý na otevření prohlížeče.
     * @param ITimeFactory $oTime Povinný čas frameworku.
     * @param MaintenancePlans $oPlans Plány údržby.
     */
    public function __construct(private ITimeFactory $oTime,private MaintenancePlans $oPlans) {
        parent::__construct($oTime);
        $this->setInterval(60);
        $this->setAllowParallelRuns(false);
    }


    // -------------------------------------------------------------------
    /**
     * Při nedostupnosti společného zámku počká na další cron.
     * @param mixed $argument Argument frameworku.
     * @return void
     */
    protected function run($argument): void {
        try { $this->oPlans->run($this->oTime->getTime()); }
        catch (\Throwable) {
            // Stav rezervace zůstane uložený; žádné citlivé údaje ani opakovaný spam logu.
        }
    }
}
