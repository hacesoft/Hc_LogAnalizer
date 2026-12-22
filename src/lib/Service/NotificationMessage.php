<?php
/**
 * Společný formát agregačních notifikací bez citlivých údajů.
 * Předpony: a pole, s řetězec, n číslo, fn funkce.
 * 2026-12-22 / 1.0.24: sjednocený obsah NTFY a Nextcloud.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Service;

final class NotificationMessage {
    // -------------------------------------------------------------------
    /**
     * Vytvoří lokalizovaný text pouze z typu a zvolených počtů.
     * @param array $aSettings Nastavení úrovní.
     * @param string $sKind Typ zprávy.
     * @param array $aCounts Počty pěti úrovní.
     * @param callable $fnTranslate Překlad.
     * @return array Nadpis, text, priorita a značky.
     */
    public static function format(array $aSettings, string $sKind, array $aCounts, callable $fnTranslate): array {
        if (!in_array($sKind, ['test', 'batch', 'daily', 'alarm'], true)
            || !array_is_list($aCounts) || count($aCounts) !== 5) {
            throw new \InvalidArgumentException('Invalid notification settings.');
        }
        foreach ($aCounts as $nCount) {
            if (!is_int($nCount) || $nCount < 0) {
                throw new \InvalidArgumentException('Invalid notification settings.');
            }
        }
        $aLabels = ['Debug', 'Info', 'Warning', 'Error', 'Fatal'];
        $aIcons = ['⚪', '🔵', '🟡', '🔴', '🟣'];
        $aSafe = [0, 0, 0, 0, 0];
        $aLines = [];
        foreach ($aSettings['levels'] as $nLevel) {
            $aSafe[$nLevel] = $aCounts[$nLevel];
            if ($sKind === 'daily' || $aCounts[$nLevel] > 0) {
                $aLines[] = $aIcons[$nLevel] . ' ' . $fnTranslate($aLabels[$nLevel]) . ': ' . $aCounts[$nLevel];
            }
        }
        $nTotal = array_sum($aSafe);
        $aTitles = [
            'test' => 'Nextcloud · Test notification',
            'batch' => 'Nextcloud · New log entries',
            'daily' => 'Nextcloud · Daily report',
            'alarm' => 'Nextcloud · Log volume alarm',
        ];
        $nPriority = match (true) {
            $sKind === 'alarm' => 5,
            $sKind === 'test' || $sKind === 'daily' => 3,
            $aSafe[4] > 0 => 5,
            $aSafe[3] > 0 => 4,
            $aSafe[2] > 0 => 3,
            default => 2,
        };
        $aTags = match (true) {
            $sKind === 'test' => ['white_check_mark'],
            $sKind === 'alarm' => ['rotating_light'],
            $sKind === 'daily' => ['bar_chart'],
            $aSafe[4] > 0 => ['rotating_light'],
            $aSafe[3] > 0 => ['x'],
            $aSafe[2] > 0 => ['warning'],
            default => ['bell'],
        };
        $sMessage = $sKind === 'test'
            ? $fnTranslate('Hc LogManager notification test.')
            : $fnTranslate('Total') . ': ' . $nTotal . "\n\n" . implode("\n", $aLines)
                . "\n\n" . $fnTranslate('Review in Hc LogManager.');
        return [
            'title' => $fnTranslate($aTitles[$sKind]),
            'message' => $sMessage,
            'priority' => $nPriority,
            'tags' => $aTags,
        ];
    }
}
