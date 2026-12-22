<?php
/**
 * Překlad a vykreslení nativní notifikace v jazyce příjemce.
 * Předpony: a pole, s řetězec, n číslo, o objekt.
 * 2026-12-22 / 1.0.24: první verze.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Notification;

use OCA\HcHclogmanager\Service\NotificationMessage;
use OCP\IGroupManager;
use OCP\IUserManager;
use OCP\IURLGenerator;
use OCP\L10N\IFactory;
use OCP\Notification\AlreadyProcessedException;
use OCP\Notification\INotification;
use OCP\Notification\INotifier;
use OCP\Notification\UnknownNotificationException;

final class Notifier implements INotifier {
    // -------------------------------------------------------------------
    /**
     * Inicializuje překlad, odkazy a kontrolu příjemce.
     * @param IFactory $oL10n Překlady.
     * @param IURLGenerator $oUrls Interní odkazy a ikona.
     * @param IGroupManager $oGroups Kontrola správce.
     * @param IUserManager $oUsers Účty.
     */
    public function __construct(private IFactory $oL10n, private IURLGenerator $oUrls,
        private IGroupManager $oGroups, private IUserManager $oUsers) {}


    // -------------------------------------------------------------------
    /** Vrátí ID aplikace. @return string */
    public function getID(): string {
        return 'hc_hclogmanager';
    }


    // -------------------------------------------------------------------
    /** Vrátí název poskytovatele. @return string */
    public function getName(): string {
        return 'Hc LogManager';
    }


    // -------------------------------------------------------------------
    /**
     * Přeloží pouze vlastní bezpečné notifikace pro stále aktivního správce.
     * @param INotification $oNotification Uložená notifikace.
     * @param string $sLanguage Jazyk příjemce.
     * @return INotification Vykreslená notifikace.
     */
    public function prepare(INotification $oNotification, string $sLanguage): INotification {
        if ($oNotification->getApp() !== $this->getID() || $oNotification->getObjectType() !== 'log_notification') {
            throw new UnknownNotificationException();
        }
        $sUid = $oNotification->getUser();
        $oUser = $this->oUsers->get($sUid);
        if ($oUser === null || !$oUser->isEnabled() || !$this->oGroups->isAdmin($sUid)) {
            throw new AlreadyProcessedException();
        }
        $aParameters = $oNotification->getSubjectParameters();
        $aLevels = $aParameters['levels'] ?? null;
        $aCounts = $aParameters['counts'] ?? null;
        if (!is_array($aLevels) || !array_is_list($aLevels) || count($aLevels) > 5 || !is_array($aCounts)) {
            throw new UnknownNotificationException();
        }
        foreach ($aLevels as $nLevel) {
            if (!is_int($nLevel) || $nLevel < 0 || $nLevel > 4) {
                throw new UnknownNotificationException();
            }
        }
        $oL10n = $this->oL10n->get($this->getID(), $sLanguage);
        try {
            $aMessage = NotificationMessage::format(['levels' => array_values(array_unique($aLevels))],
                $oNotification->getSubject(), $aCounts, static fn(string $sKey): string => $oL10n->t($sKey));
        } catch (\InvalidArgumentException) {
            throw new UnknownNotificationException();
        }
        return $oNotification->setParsedSubject($aMessage['title'])
            ->setParsedMessage($aMessage['message'])
            ->setIcon($this->oUrls->getAbsoluteURL($this->oUrls->imagePath($this->getID(), 'app.svg')))
            ->setLink($this->oUrls->linkToRouteAbsolute($this->getID() . '.page.index'));
    }
}
