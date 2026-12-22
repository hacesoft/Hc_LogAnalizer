<?php
/**
 * Doručení agregované zprávy nativním notifikačním API Nextcloudu.
 * Předpony: a pole, s řetězec, b bool, o objekt, n číslo.
 * 2026-12-22 / 1.0.24: první verze.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Service;

use OCP\App\IAppManager;
use OCP\IUserManager;
use OCP\Notification\IManager;

final class NextcloudNotificationPublisher {
    // -------------------------------------------------------------------
    /**
     * Inicializuje nativní transport.
     * @param IManager $oManager Notifikační API.
     * @param IAppManager $oApps Dostupnost aplikace Notifications.
     * @param IUserManager $oUsers Účty.
     */
    public function __construct(private IManager $oManager, private IAppManager $oApps, private IUserManager $oUsers) {}


    // -------------------------------------------------------------------
    /**
     * Předá notifikačnímu API pouze typ, vybrané úrovně a jejich počty.
     * @param string $sUid ID příjemce ověřené službou správců.
     * @param array $aSettings Nastavení úrovní.
     * @param string $sKind Typ zprávy.
     * @param array $aCounts Počty pěti úrovní.
     * @return bool Přijetí nativním API.
     */
    public function publish(string $sUid, array $aSettings, string $sKind, array $aCounts): bool {
        try {
            $oUser = $this->oUsers->get($sUid);
            if ($oUser === null || !$oUser->isEnabled() || !$this->oApps->isEnabledForUser('notifications', $oUser)) {
                return false;
            }
            NotificationMessage::format($aSettings, $sKind, $aCounts, static fn(string $sKey): string => $sKey);
            $aSafe = [0, 0, 0, 0, 0];
            foreach ($aSettings['levels'] as $nLevel) {
                $aSafe[$nLevel] = $aCounts[$nLevel];
            }
            $oNotification = $this->oManager->createNotification();
            $oNotification->setApp('hc_hclogmanager')
                ->setUser($sUid)
                ->setDateTime(new \DateTime())
                ->setObject('log_notification', bin2hex(random_bytes(12)))
                ->setSubject($sKind, ['levels' => $aSettings['levels'], 'counts' => $aSafe]);
            $this->oManager->notify($oNotification);
            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
