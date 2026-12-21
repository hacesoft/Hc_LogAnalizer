<?php
/**
 * Čistý stavový automat notifikací: dávky, časový strop, denní okno, alarm a opakování.
 * Předpony: a pole, n číslo, s řetězec, o objekt, b bool.
 * 2026-12-21 / 1.0.18: první verze.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Service;

final class NotificationPlan {
    private const ZERO = [0, 0, 0, 0, 0];

    // -------------------------------------------------------------------
    /**
     * Vypočítá následující lokální plánovaný čas; zohlední pásmo a letní čas.
     * @param array $aSettings Nastavení denního času a pásma.
     * @param int $nNow Aktuální Unix čas.
     * @return int Nejbližší budoucí plánovaný čas.
     */
    public static function nextDaily(array $aSettings, int $nNow): int {
        $oZone = new \DateTimeZone($aSettings['timezone']);
        $oNow = (new \DateTimeImmutable('@' . $nNow))->setTimezone($oZone);
        [$nHour, $nMinute] = array_map('intval', explode(':', $aSettings['dailyTime']));
        $oDue = $oNow->setTime($nHour, $nMinute);
        if ($oDue->getTimestamp() <= $nNow) {
            $oDue = $oNow->modify('+1 day')->setTime($nHour, $nMinute);
        }
        return $oDue->getTimestamp();
    }


    // -------------------------------------------------------------------
    /**
     * Založí nové sledování od aktuálního snímku, bez starých zpráv.
     * @param array $aSettings Nastavení.
     * @param array $aSnapshot Agregované čítače a generace.
     * @param int $nNow Aktuální čas.
     * @return array Výchozí perzistentní stav.
     */
    public static function start(array $aSettings, array $aSnapshot, int $nNow): array {
        return [
            'cursor' => $aSnapshot['counts'], 'epoch' => $aSnapshot['epoch'],
            'pending' => self::ZERO, 'pendingInWindow' => self::ZERO, 'first' => 0, 'last' => 0, 'window' => self::ZERO,
            'due' => self::nextDaily($aSettings, $nNow), 'alarmSent' => false,
            'retryAt' => 0, 'failures' => 0, 'lastSent' => 0, 'lastTest' => 0,
            'status' => 'ready', 'gap' => false,
        ];
    }


    // -------------------------------------------------------------------
    /**
     * Započítá pouze nové čítače z potvrzené transakce.
     * Při ztrátě kurzoru nepřičítá nejistý přírůstek; stará dávka zůstává.
     * @param array $aSettings Aktivní nastavení.
     * @param array $aState Uložený stav.
     * @param array $aSnapshot Nový agregovaný snímek.
     * @param int $nNow Čas pozorování.
     * @return array Nový stav, beze změny zdrojového logu.
     */
    public static function observe(array $aSettings, array $aState, array $aSnapshot, int $nNow): array {
        $aDelta = self::ZERO;
        $bGap = $aState['epoch'] !== $aSnapshot['epoch'];
        for ($nLevel = 0; $nLevel < 5; ++$nLevel) {
            if ($aSnapshot['counts'][$nLevel] < $aState['cursor'][$nLevel]) {
                $bGap = true;
            }
            if (in_array($nLevel, $aSettings['levels'], true)) {
                $aDelta[$nLevel] = max(0, $aSnapshot['counts'][$nLevel] - $aState['cursor'][$nLevel]);
            }
        }
        $aState['cursor'] = $aSnapshot['counts'];
        $aState['epoch'] = $aSnapshot['epoch'];
        if ($bGap) {
            $aState['gap'] = true;
            return $aState;
        }
        if (array_sum($aDelta) === 0) {
            return $aState;
        }
        for ($nLevel = 0; $nLevel < 5; ++$nLevel) {
            $aState['window'][$nLevel] += $aDelta[$nLevel];
            if ($aSettings['mode'] !== 'daily') {
                $aState['pending'][$nLevel] += $aDelta[$nLevel];
                $aState['pendingInWindow'][$nLevel] += $aDelta[$nLevel];
            }
        }
        if ($aSettings['mode'] !== 'daily') {
            if ($aState['first'] === 0) {
                $aState['first'] = $nNow;
            }
            $aState['last'] = $nNow;
        }
        return $aState;
    }


    // -------------------------------------------------------------------
    /**
     * Vybere nejvýše jednu zprávu na průchod; alarm má nejvyšší prioritu.
     * Ukončí denní okno bez odeslání, je-li souhrn vypnutý či nahrazený alarmem.
     * @param array $aSettings Aktivní nastavení.
     * @param array $aState Stav předaný odkazem (může se posunout termín).
     * @param int $nNow Aktuální čas.
     * @return array|null Typ zprávy a pět počtů, nebo žádná zpráva.
     */
    public static function decide(array $aSettings, array &$aState, int $nNow): ?array {
        if ($aState['retryAt'] > $nNow) {
            return null;
        }
        if ($aSettings['alarm'] && !$aState['alarmSent']
            && array_sum($aState['window']) >= NotificationSettings::threshold($aSettings)) {
            return ['kind' => 'alarm', 'counts' => $aState['window']];
        }
        if ($nNow >= $aState['due']) {
            if ($aSettings['mode'] !== 'batch' && (!$aState['alarmSent'] || $aSettings['dailyAfterAlarm'])) {
                return ['kind' => 'daily', 'counts' => $aState['window']];
            }
            self::resetWindow($aSettings, $aState, $nNow);
        }
        if ($aSettings['mode'] !== 'daily' && array_sum($aState['pending']) > 0
            && ($nNow >= $aState['last'] + $aSettings['quietMinutes'] * 60
                || $nNow >= $aState['first'] + $aSettings['maxMinutes'] * 60)) {
            return ['kind' => 'batch', 'counts' => $aState['pending']];
        }
        return null;
    }


    // -------------------------------------------------------------------
    /**
     * Posune denní okno na další termín, nevytváří frontu zmeškaných souhrnů.
     * @param array $aSettings Nastavení času a pásma.
     * @param array $aState Stav předaný odkazem.
     * @param int $nNow Okamžik uzavření okna.
     * @return void
     */
    private static function resetWindow(array $aSettings, array &$aState, int $nNow): void {
        $aState['window'] = self::ZERO;
        $aState['pendingInWindow'] = self::ZERO;
        $aState['alarmSent'] = false;
        $aState['due'] = self::nextDaily($aSettings, $nNow);
    }


    // -------------------------------------------------------------------
    /**
     * Potvrdí doručení až po HTTP úspěchu; jinak zachová čítače a nastaví backoff.
     * @param array $aSettings Aktivní nastavení.
     * @param array $aState Stav předaný odkazem.
     * @param string $sKind Typ právě odeslané zprávy.
     * @param int $nNow Aktuální čas.
     * @param bool $bSuccess Výsledek přenosu.
     * @return void
     */
    public static function complete(array $aSettings, array &$aState, string $sKind, int $nNow, bool $bSuccess): void {
        if (!$bSuccess) {
            $aState['failures'] = min(5, $aState['failures'] + 1);
            $aState['retryAt'] = $nNow + min(3600, 300 * (2 ** ($aState['failures'] - 1)));
            $aState['status'] = 'failed';
            return;
        }
        $aState['failures'] = 0;
        $aState['retryAt'] = 0;
        $aState['lastSent'] = $nNow;
        $aState['status'] = 'sent';
        // Alarm a denní souhrn obsahují celé aktuální okno; neposílat je znovu jen jako dávku.
        // Při přechodu okna mohou v dávce zbýt starší položky, odečteme pouze skutečně pokryté.
        for ($nLevel = 0; $nLevel < 5; ++$nLevel) {
            $aState['pending'][$nLevel] = $sKind === 'batch' ? 0
                : max(0, $aState['pending'][$nLevel] - $aState['pendingInWindow'][$nLevel]);
            $aState['pendingInWindow'][$nLevel] = 0;
        }
        if (array_sum($aState['pending']) === 0) {
            $aState['first'] = $aState['last'] = 0;
        }
        if ($sKind === 'alarm') {
            $aState['alarmSent'] = true;
            if ($nNow >= $aState['due'] && ($aSettings['mode'] === 'batch' || !$aSettings['dailyAfterAlarm'])) {
                self::resetWindow($aSettings, $aState, $nNow);
            }
        } elseif ($sKind === 'daily') {
            self::resetWindow($aSettings, $aState, $nNow);
        }
    }
}
