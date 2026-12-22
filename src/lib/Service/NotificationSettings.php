<?php
/**
 * Validace osobních nastavení NTFY a cílové adresy.
 * Předpony: a pole, s řetězec, n číslo, b bool.
 * 2026-12-21 / 1.0.18: první verze.
 * 2026-12-22 / 1.0.24: společná validace nezávislých kanálů.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Service;

final class NotificationSettings {
    public const PUBLIC_URL = 'https://ntfy.sh';

    // -------------------------------------------------------------------
    /**
     * Vrátí bezpečné výchozí hodnoty, vše vypnuto.
     * @param string $sChannel Kanál ntfy nebo native.
     * @return array Nastavení bez přihlašovacího tokenu.
     */
    public static function defaults(string $sChannel = 'ntfy'): array {
        if (!in_array($sChannel, ['ntfy', 'native'], true)) {
            throw new \InvalidArgumentException('Invalid notification settings.');
        }
        $aDefaults = [
            'enabled' => false, 'server' => 'public', 'url' => '', 'topic' => '',
            'allowLocal' => false, 'levels' => [2, 3, 4], 'mode' => 'batch',
            'quietMinutes' => 5, 'maxMinutes' => 15, 'dailyTime' => '20:00',
            'timezone' => 'UTC', 'alarm' => false, 'baseline' => 30,
            'increase' => 100, 'minimum' => 5, 'dailyAfterAlarm' => false,
        ];
        if ($sChannel === 'native') {
            unset($aDefaults['server'], $aDefaults['url'], $aDefaults['topic'], $aDefaults['allowLocal']);
        }
        return $aDefaults;
    }


    // -------------------------------------------------------------------
    /**
     * Ověří celý formulář a nepřijme cizí pole nebo implicitní přetypování.
     * @param array $aInput Nastavení z API nebo úložiště.
     * @param string $sChannel Kanál ntfy nebo native.
     * @return array Normalizované hodnoty; neplatná data vyvolají výjimku.
     */
    public static function validate(array $aInput, string $sChannel = 'ntfy'): array {
        $aDefaults = self::defaults($sChannel);
        if (array_diff_key($aInput, $aDefaults) || array_diff_key($aDefaults, $aInput)) {
            throw new \InvalidArgumentException('Invalid notification settings.');
        }
        foreach ($sChannel === 'ntfy' ? ['enabled', 'allowLocal', 'alarm', 'dailyAfterAlarm'] : ['enabled', 'alarm', 'dailyAfterAlarm'] as $sKey) {
            if (!is_bool($aInput[$sKey])) {
                throw new \InvalidArgumentException('Invalid notification settings.');
            }
        }
        foreach (['quietMinutes' => [0, 1440], 'maxMinutes' => [1, 1440],
            'baseline' => [0, 100000000], 'increase' => [0, 10000],
            'minimum' => [1, 100000000]] as $sKey => [$nMin, $nMax]) {
            if (!is_int($aInput[$sKey]) || $aInput[$sKey] < $nMin || $aInput[$sKey] > $nMax) {
                throw new \InvalidArgumentException('Invalid notification settings.');
            }
        }
        if ($aInput['quietMinutes'] > $aInput['maxMinutes']
            || ($sChannel === 'ntfy' && !in_array($aInput['server'], ['public', 'private'], true))
            || !in_array($aInput['mode'], ['batch', 'daily', 'both'], true)
            || !is_string($aInput['dailyTime'])
            || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $aInput['dailyTime'])
            || !is_string($aInput['timezone'])
            || !in_array($aInput['timezone'], \DateTimeZone::listIdentifiers(\DateTimeZone::ALL_WITH_BC), true)) {
            throw new \InvalidArgumentException('Invalid notification settings.');
        }
        if (!is_array($aInput['levels']) || !array_is_list($aInput['levels'])
            || count($aInput['levels']) > 5 || ($aInput['enabled'] && !$aInput['levels'])) {
            throw new \InvalidArgumentException('Invalid notification settings.');
        }
        foreach ($aInput['levels'] as $nLevel) {
            if (!is_int($nLevel) || $nLevel < 0 || $nLevel > 4) {
                throw new \InvalidArgumentException('Invalid notification settings.');
            }
        }
        $aInput['levels'] = array_values(array_unique($aInput['levels']));
        sort($aInput['levels']);
        if ($sChannel === 'native') {
            return array_replace($aDefaults, $aInput);
        }
        if (!is_string($aInput['topic']) || !is_string($aInput['url'])) {
            throw new \InvalidArgumentException('Invalid notification settings.');
        }
        $aInput['topic'] = trim($aInput['topic']);
        if (($aInput['topic'] !== '' || $aInput['enabled'])
            && !preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $aInput['topic'])) {
            throw new \InvalidArgumentException('Invalid notification topic.');
        }
        if ($aInput['server'] === 'public') {
            $aInput['url'] = '';
            $aInput['allowLocal'] = false;
        } else {
            $aInput['url'] = rtrim(trim($aInput['url']), '/');
            if ($aInput['url'] !== '' || $aInput['enabled']) {
                self::validateUrl($aInput['url'], $aInput['allowLocal']);
            }
        }
        // Stabilní pořadí klíčů pro porovnání změn předvoleb.
        return array_replace($aDefaults, $aInput);
    }


    // -------------------------------------------------------------------
    /**
     * Ověří pouze absolutní základní URL bez uživatele, dotazu či fragmentu.
     * Lokální HTTP vyžaduje samostatný souhlas a neumožňuje token.
     * @param string $sUrl URL privátního serveru.
     * @param bool $bAllowLocal Výslovný souhlas správce s lokální adresou.
     * @return void Při neplatné adrese vyvolá výjimku.
     */
    private static function validateUrl(string $sUrl, bool $bAllowLocal): void {
        if (strlen($sUrl) > 512 || preg_match('/[^\x21-\x7e]|\\\\/', $sUrl)) {
            throw new \InvalidArgumentException('Invalid notification server.');
        }
        $aUrl = parse_url($sUrl);
        if (!is_array($aUrl) || !isset($aUrl['scheme'], $aUrl['host'])
            || (!($aUrl['scheme'] === 'https') && !($bAllowLocal && $aUrl['scheme'] === 'http'))
            || isset($aUrl['user']) || isset($aUrl['pass'])
            || isset($aUrl['query']) || isset($aUrl['fragment'])
            || (isset($aUrl['port']) && ($aUrl['port'] < 1 || $aUrl['port'] > 65535))
            || !preg_match('~^(?:/[A-Za-z0-9_\~-]+(?:\.[A-Za-z0-9_\~-]+)*)*$~D', $aUrl['path'] ?? '')) {
            throw new \InvalidArgumentException('Invalid notification server.');
        }
        $sHost = $aUrl['host'];
        if (!filter_var(trim($sHost, '[]'), FILTER_VALIDATE_IP)
            && !filter_var($sHost, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            throw new \InvalidArgumentException('Invalid notification server.');
        }
    }


    // -------------------------------------------------------------------
    /**
     * Vrátí základní URL skutečného cíle, nikoli odkaz z obsahu logu.
     * @param array $aSettings Ověřené nastavení.
     * @return string Základní URL.
     */
    public static function endpoint(array $aSettings): string {
        return $aSettings['server'] === 'public' ? self::PUBLIC_URL : $aSettings['url'];
    }


    // -------------------------------------------------------------------
    /**
     * Ověří použitelnost cíle i při vypnutých automatických notifikacích.
     * @param array $aSettings Ověřené nastavení.
     * @param string $sToken Rozšifrovaný token pouze pro daný cíl.
     * @return void Vyvolá výjimku při neúplné konfiguraci.
     */
    public static function validateDestination(array $aSettings, string $sToken): void {
        if ($aSettings['topic'] === '' || self::endpoint($aSettings) === '') {
            throw new \InvalidArgumentException('Invalid notification topic or server.');
        }
        if ($sToken !== '' && (!preg_match('/^[A-Za-z0-9_.~-]{1,512}$/D', $sToken)
            || !str_starts_with(self::endpoint($aSettings), 'https://'))) {
            throw new \InvalidArgumentException('Notification tokens require HTTPS.');
        }
    }


    // -------------------------------------------------------------------
    /**
     * Vypočítá hranici alarmu z běžného denního počtu a procentního nárůstu.
     * @param array $aSettings Ověřené nastavení.
     * @return int Počet vybraných záznamů, při kterém se alarm aktivuje.
     */
    public static function threshold(array $aSettings): int {
        if ($aSettings['baseline'] === 0) {
            return $aSettings['minimum'];
        }
        return max($aSettings['minimum'], (int)ceil(
            $aSettings['baseline'] * (100 + $aSettings['increase']) / 100
        ));
    }
}
