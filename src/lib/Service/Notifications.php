<?php
/**
 * Osobní profily správců, šifrovaný token, stav a periodické doručování.
 * Předpony: a pole, n číslo, s řetězec, b bool, o objekt, h stream, fn funkce.
 * 2026-12-21 / 1.0.18: první verze.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Service;

use OCP\IConfig;
use OCP\IGroupManager;
use OCP\IUserManager;
use OCP\L10N\IFactory;
use OCP\Security\ICrypto;

final class Notifications {
    private const APP = 'hc_hclogmanager';
    private const KEY = 'ntfy_profile';

    // -------------------------------------------------------------------
    /**
     * Inicializuje službu nativní konfigurace, statistiky a transportu.
     * @param IConfig $oConfig Uživatelský a systémový config.
     * @param IGroupManager $oGroups Kontrola členství správce.
     * @param IUserManager $oUsers Kontrola aktivního účtu.
     * @param ICrypto $oCrypto Šifrování tokenu Nextcloudem.
     * @param IFactory $oL10n Továrna překladů.
     * @param Statistics $oStats Transakční čítače.
     * @param NtfyPublisher $oPublisher Omezený HTTP transport.
     */
    public function __construct(
        private IConfig $oConfig,
        private IGroupManager $oGroups,
        private IUserManager $oUsers,
        private ICrypto $oCrypto,
        private IFactory $oL10n,
        private Statistics $oStats,
        private NtfyPublisher $oPublisher,
    ) {}


    // -------------------------------------------------------------------
    /**
     * Serializuje běhy cronu, změny cíle, testy a stav fronty.
     * @param callable $fnWork Akce pod zámkem.
     * @return mixed Výsledek akce, nebo výjimka při souběhu.
     */
    private function locked(callable $fnWork): mixed {
        $sPath = rtrim((string)$this->oConfig->getSystemValue('datadirectory', ''), '/') . '/.hc-log-ntfy.lock';
        if (is_link($sPath)) {
            throw new \RuntimeException('Notifications unavailable.');
        }
        $hLock = @fopen($sPath, 'c+b');
        if (!$hLock) {
            throw new \RuntimeException('Notifications unavailable.');
        }
        try {
            @chmod($sPath, 0600);
            if (!flock($hLock, LOCK_EX | LOCK_NB)) {
                throw new \RuntimeException('Notifications busy. Try again.');
            }
            return $fnWork();
        } finally {
            fclose($hLock);
        }
    }


    // -------------------------------------------------------------------
    /**
     * Ověří, že účet stále existuje, je aktivní a je skutečným správcem.
     * @param string $sUid ID účtu.
     * @return bool Oprávnění.
     */
    private function allowed(string $sUid): bool {
        $oUser = $this->oUsers->get($sUid);
        return $oUser !== null && $oUser->isEnabled() && $this->oGroups->isAdmin($sUid);
    }


    // -------------------------------------------------------------------
    /**
     * Načte jediný uživatelský profil. Chybný stav nesmí odesílat.
     * @param string $sUid ID účtu.
     * @return array Nastavení, šifrovaný token a stav.
     */
    private function read(string $sUid): array {
        $sRaw = $this->oConfig->getUserValue($sUid, self::APP, self::KEY, '');
        if ($sRaw === '') {
            return ['settings' => NotificationSettings::defaults(), 'secret' => '', 'state' => [], 'saved' => false];
        }
        $aProfile = json_decode($sRaw, true, 32, JSON_THROW_ON_ERROR);
        $aProfile['settings'] = NotificationSettings::validate($aProfile['settings']);
        $aProfile['saved'] = true;
        return $aProfile;
    }


    // -------------------------------------------------------------------
    /**
     * Zapíše celý profil atomicky do jednoho uživatelského config klíče.
     * @param string $sUid ID účtu.
     * @param array $aProfile Nastavení, šifrovaný token a stav.
     * @return void
     */
    private function write(string $sUid, array $aProfile): void {
        unset($aProfile['saved']);
        $this->oConfig->setUserValue($sUid, self::APP, self::KEY, json_encode($aProfile, JSON_THROW_ON_ERROR));
    }


    // -------------------------------------------------------------------
    /**
     * Vrátí pouze bezpečnou projekci vlastního profilu pro rozhraní.
     * @param array $aProfile Profil.
     * @return array Nastavení, souhrnný stav a příznak uloženého tokenu.
     */
    private function view(array $aProfile): array {
        $aState = $aProfile['state'];
        return [
            'settings' => $aProfile['settings'],
            'hasToken' => $aProfile['secret'] !== '',
            'saved' => $aProfile['saved'] ?? true,
            'status' => $aState['status'] ?? 'ready',
            'pending' => array_sum($aState['pending'] ?? []),
            'windowCount' => array_sum($aState['window'] ?? []),
            'lastSent' => $aState['lastSent'] ?? 0,
            'nextDaily' => $aProfile['settings']['enabled'] ? ($aState['due'] ?? 0) : 0,
            'retryAt' => $aState['retryAt'] ?? 0,
            'gap' => $aState['gap'] ?? false,
            'threshold' => NotificationSettings::threshold($aProfile['settings']),
        ];
    }


    // -------------------------------------------------------------------
    /**
     * Načte pouze vlastní profil správce, bez klíče a detailů logu.
     * @param string $sUid ID účtu z aktuální relace.
     * @return array Bezpečná projekce.
     */
    public function get(string $sUid): array {
        if (!$this->allowed($sUid)) {
            throw new \RuntimeException('Forbidden');
        }
        return $this->view($this->read($sUid));
    }


    // -------------------------------------------------------------------
    /**
     * Získá konzistentní snímek po případném inkrementálním sběru.
     * @param bool $bForce Vyžaduje čerstvý sběr při startu monitoringu.
     * @return array Čítače, čas a generace oddělené od logu.
     */
    private function snapshot(bool $bForce = false): array {
        return $this->oStats->locked(function() use ($bForce): array {
            $aSnapshot = $this->oStats->notificationSnapshot();
            if ($bForce || $aSnapshot['updated'] < time() - 50 || $aSnapshot['remaining'] > 0) {
                $this->oStats->collect($this->oStats->path());
                $aSnapshot = $this->oStats->notificationSnapshot();
            }
            return $aSnapshot;
        });
    }


    // -------------------------------------------------------------------
    /**
     * Uloží nastavení a při změně založí nový interval bez historické záplavy.
     * Změna cíle nikdy automaticky nepřenese starý autentizační token.
     * @param string $sUid ID aktuálního správce.
     * @param array $aSettings Nové nastavení.
     * @param string $sToken Nový token; prázdný ponechá stávající pouze pro stejný cíl.
     * @param bool $bRemoveToken Výslovné odstranění tokenu.
     * @return array Bezpečná projekce uloženého profilu.
     */
    public function save(string $sUid, array $aSettings, string $sToken, bool $bRemoveToken): array {
        return $this->locked(function() use ($sUid, $aSettings, $sToken, $bRemoveToken): array {
            if (!$this->allowed($sUid)) {
                throw new \RuntimeException('Forbidden');
            }
            $aSettings = NotificationSettings::validate($aSettings);
            if ($bRemoveToken && $sToken !== '') {
                throw new \InvalidArgumentException('Invalid notification settings.');
            }
            $aOld = $this->read($sUid);
            $bSameTarget = NotificationSettings::endpoint($aOld['settings']) === NotificationSettings::endpoint($aSettings)
                && $aOld['settings']['topic'] === $aSettings['topic'];
            $sSecret = ($bSameTarget && !$bRemoveToken) ? $aOld['secret'] : '';
            $sPlain = $sToken !== '' ? $sToken : ($sSecret !== '' ? $this->oCrypto->decrypt($sSecret) : '');
            if ($aSettings['enabled'] || $sPlain !== '') {
                NotificationSettings::validateDestination($aSettings, $sPlain);
            }
            if ($sToken !== '') {
                $sSecret = $this->oCrypto->encrypt($sToken);
            }
            $aState = $aOld['state'];
            $bChanged = !$aOld['saved'] || $aSettings !== $aOld['settings'] || $sSecret !== $aOld['secret'];
            if ($bChanged) {
                // Bez aktivace nesbíráme ani neuchováváme čekající notifikace.
                if ($aSettings['enabled']) {
                    $aSnapshot = $this->snapshot(true);
                    if ($aSnapshot['remaining'] > 0) {
                        throw new \RuntimeException('Complete statistics collection before enabling notifications.');
                    }
                    $aState = NotificationPlan::start($aSettings, $aSnapshot, time());
                } else {
                    $aState = [];
                }
                $aState['lastTest'] = $aOld['state']['lastTest'] ?? 0;
            }
            $aProfile = ['settings' => $aSettings, 'secret' => $sSecret, 'state' => $aState];
            $this->write($sUid, $aProfile);
            return $this->view($aProfile);
        });
    }


    // -------------------------------------------------------------------
    /**
     * Odešle jedinou pevnou testovací zprávu na uložený cíl i při vypnutém sledování.
     * @param string $sUid ID aktuálního správce.
     * @return array Úspěšnost přijetí serverem bez obsahu jeho odpovědi.
     */
    public function test(string $sUid): array {
        return $this->locked(function() use ($sUid): array {
            if (!$this->allowed($sUid)) {
                throw new \RuntimeException('Forbidden');
            }
            $aProfile = $this->read($sUid);
            $aSettings = $aProfile['settings'];
            $sToken = $aProfile['secret'] !== '' ? $this->oCrypto->decrypt($aProfile['secret']) : '';
            NotificationSettings::validateDestination($aSettings, $sToken);
            $nNow = time();
            if (($aProfile['state']['lastTest'] ?? 0) + 30 > $nNow) {
                throw new \RuntimeException('Wait before sending another test.');
            }
            $aProfile['state']['lastTest'] = $nNow;
            $this->write($sUid, $aProfile);
            $oL10n = $this->oL10n->get(self::APP, $this->oL10n->getUserLanguage($this->oUsers->get($sUid)));
            $bOk = $this->oPublisher->publish($aSettings, $sToken, 'test', [0, 0, 0, 0, 0], fn(string $sKey): string => $oL10n->t($sKey));
            return ['ok' => $bOk];
        });
    }


    // -------------------------------------------------------------------
    /**
     * Provede dávku pro všechny aktivní správce s povoleným osobním profilem.
     * Síťové požadavky jsou serverové a nikdy neběží při pouhém otevření UI.
     * @return void Změny stavu a výsledek doručování se ukládají per správce.
     */
    public function run(): void {
        $this->locked(function(): void {
            $aProfiles = [];
            $oGroup = $this->oGroups->get('admin');
            if ($oGroup === null) {
                return;
            }
            foreach ($oGroup->getUsers() as $oUser) {
                $sUid = $oUser->getUID();
                if (!$this->allowed($sUid)) {
                    continue;
                }
                try {
                    $aProfile = $this->read($sUid);
                    if ($aProfile['settings']['enabled']) {
                        $aProfiles[$sUid] = $aProfile;
                    }
                } catch (\Throwable) {
                    // Poškozený profil neodesílá a neblokuje jiné správce.
                }
            }
            if (!$aProfiles) {
                return;
            }
            try {
                $aSnapshot = $this->snapshot();
                if ($aSnapshot['remaining'] > 0) {
                    throw new \RuntimeException('Statistics collection incomplete.');
                }
            } catch (\Throwable) {
                foreach ($aProfiles as $sUid => $aProfile) {
                    $aProfile['state']['status'] = 'collection';
                    $this->write((string)$sUid, $aProfile);
                }
                return;
            }
            foreach ($aProfiles as $sUid => $aProfile) {
                try {
                    $this->deliver((string)$sUid, $aProfile, $aSnapshot, time());
                } catch (\Throwable) {
                    // Selhání jednoho profilu nesmí zablokovat ostatní.
                }
            }
        });
    }


    // -------------------------------------------------------------------
    /**
     * Aktualizuje a persistuje počty před pokusem o síťové doručení.
     * @param string $sUid ID správce.
     * @param array $aProfile Osobní profil.
     * @param array $aSnapshot Agregovaný snímek.
     * @param int $nNow Aktuální čas.
     * @return void Stav fronty přetrvá restart.
     */
    private function deliver(string $sUid, array $aProfile, array $aSnapshot, int $nNow): void {
        if (!$this->allowed($sUid)) {
            return;
        }
        $aSettings = $aProfile['settings'];
        $aState = NotificationPlan::observe($aSettings, $aProfile['state'], $aSnapshot, $nNow);
        if ($aState['status'] === 'collection') {
            $aState['status'] = 'ready';
        }
        $aMessage = NotificationPlan::decide($aSettings, $aState, $nNow);
        $bDeliver = $aMessage !== null;
        if ($bDeliver) {
            // Ochranný předzápis brání rychlému opakování při pádu po přijetí HTTP.
            $aState['retryAt'] = $nNow + 300;
            $aState['status'] = 'sending';
        }
        if ($aState !== $aProfile['state']) {
            $aProfile['state'] = $aState;
            $this->write($sUid, $aProfile);
        }
        if (!$bDeliver) {
            return;
        }
        try {
            $sToken = $aProfile['secret'] !== '' ? $this->oCrypto->decrypt($aProfile['secret']) : '';
            $oL10n = $this->oL10n->get(self::APP, $this->oL10n->getUserLanguage($this->oUsers->get($sUid)));
            $bOk = $this->oPublisher->publish($aSettings, $sToken, $aMessage['kind'], $aMessage['counts'],
                fn(string $sKey): string => $oL10n->t($sKey));
        } catch (\Throwable) {
            $bOk = false;
        }
        NotificationPlan::complete($aSettings, $aState, $aMessage['kind'], time(), $bOk);
        $aProfile['state'] = $aState;
        $this->write($sUid, $aProfile);
    }
}
