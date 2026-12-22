<?php
/**
 * Časově citlivý cron NTFY a nativních notifikací; nezávislý na otevření prohlížeče.
 * Předpony: o objekt; argument je povinný parametr frameworku.
 * 2026-12-21 / 1.0.18: první verze.
 * 2026-12-22 / 1.0.24: společný cron obou kanálů.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\BackgroundJob;

use OCP\BackgroundJob\TimedJob;
use OCP\AppFramework\Utility\ITimeFactory;
use OCA\HcHclogmanager\Service\Notifications;

final class SendNotifications extends TimedJob {
    // -------------------------------------------------------------------
    /**
     * Nastaví minimální periodu běhu na minutu, skutečnou frekvenci určuje Nextcloud.
     * @param ITimeFactory $oTime Povinný čas frameworku.
     * @param Notifications $oNotifications Služba profilů.
     */
    public function __construct(ITimeFactory $oTime, private Notifications $oNotifications) {
        parent::__construct($oTime);
        $this->setInterval(60);
        $this->setAllowParallelRuns(false);
    }


    // -------------------------------------------------------------------
    /**
     * Spustí omezený sběr/doručení; při souběhu počká na další běh.
     * @param mixed $argument Argument cronu.
     * @return void
     */
    protected function run($argument): void {
        try {
            $this->oNotifications->run();
        } catch (\Throwable) {
            // Žádné vypisování URL, tokenu nebo detailů odpovědi do logu.
        }
    }
}
