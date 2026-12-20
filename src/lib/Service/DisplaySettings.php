<?php
/**
 * Normalizace osobních předvoleb zobrazení protokolu.
 * Předpony: a pole, n číslo, s řetězec, b příznak, o objekt.
 * 2026-12-18 / 1.0.2: viditelnost a barevnost pěti úrovní.
 * 2026-12-18 / 1.0.3: volitelný přehled počtů, zpětná kompatibilita předvoleb.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Service;

use InvalidArgumentException;

final class DisplaySettings {
    public const DEFAULTS = [
        'levelsMask' => 31,
        'colorRows' => true,
        'showCounts' => true,
        'color0' => '#dcefd7',
        'color1' => '#d6eaf5',
        'color2' => '#fff3d4',
        'color3' => '#f4d7d9',
        'color4' => '#d9c2e9',
    ];

    // -------------------------------------------------------------------
    /**
     * Ověří všechny hodnoty před uložením. Neprovádí I/O.
     * @param array $aValues Předvolby přihlášeného uživatele.
     * @return array Ověřené a normalizované předvolby; při chybě výjimka.
     */
    public static function validate(array $aValues): array {
        $aValues += ['showCounts' => true];
        if (count($aValues) !== count(self::DEFAULTS) ||
            array_diff_key($aValues, self::DEFAULTS) ||
            !is_int($aValues['levelsMask'] ?? null) ||
            $aValues['levelsMask'] < 1 || $aValues['levelsMask'] > 31 ||
            !is_bool($aValues['colorRows'] ?? null) ||
            !is_bool($aValues['showCounts'] ?? null)) {
            throw new InvalidArgumentException('Invalid display settings.');
        }
        for ($nLevel = 0; $nLevel < 5; ++$nLevel) {
            $sKey = 'color' . $nLevel;
            if (!is_string($aValues[$sKey] ?? null) ||
                !preg_match('/^#[0-9a-f]{6}$/iD', $aValues[$sKey])) {
                throw new InvalidArgumentException('Invalid display settings.');
            }
            $aValues[$sKey] = strtolower($aValues[$sKey]);
        }
        return $aValues;
    }

    // -------------------------------------------------------------------
    /**
     * Načte uložené JSON předvolby a bezpečně vrátí výchozí hodnoty při poškození.
     * @param string $sStored Uložená konfigurace.
     * @return array Předvolby zobrazení, bez zápisu.
     */
    public static function decode(string $sStored): array {
        $aValues = json_decode($sStored, true);
        if (!is_array($aValues)) return self::DEFAULTS;
        try {
            return self::validate($aValues);
        } catch (InvalidArgumentException $oError) {
            return self::DEFAULTS;
        }
    }
}
