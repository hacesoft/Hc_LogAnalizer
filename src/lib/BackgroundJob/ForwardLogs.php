<?php
/** Cron externího logování. Předpony: o objekt. 2026-12-23 / 1.2.0: první verze. */
declare(strict_types=1);
namespace OCA\HcHclogmanager\BackgroundJob;

use OCP\BackgroundJob\TimedJob;
use OCP\AppFramework\Utility\ITimeFactory;
use OCA\HcHclogmanager\Service\ExternalLogForwarder;

final class ForwardLogs extends TimedJob {
    // -------------------------------------------------------------------
    /** @param ITimeFactory $oTime Čas. @param ExternalLogForwarder $oForward Služba. */
    public function __construct(ITimeFactory $oTime,private ExternalLogForwarder $oForward) {
        parent::__construct($oTime);$this->setInterval(60);$this->setAllowParallelRuns(false);
    }


    // -------------------------------------------------------------------
    /** Omezená dávka nezávislá na UI; žádné citlivé údaje do systémového logu. @param mixed $argument Argument cronu. @return void */
    protected function run($argument): void {
        try {$this->oForward->run();} catch (\Throwable) {}
    }
}
