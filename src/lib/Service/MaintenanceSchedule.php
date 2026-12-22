<?php
/**
 * Validace a kalendář globálních plánů; bez I/O.
 * Předpony: a pole, s text, n číslo, o objekt, b bool, m smíšená hodnota.
 * 2026-12-21 / 1.0.23: denní a týdenní plán s IANA pásmem.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Service;

final class MaintenanceSchedule {

    // -------------------------------------------------------------------
    /**
     * Ověří všechny údaje plánu a odmítne neznámé položky.
     * @param array $aValues Hodnoty z formuláře nebo databáze.
     * @return array Normalizované hodnoty.
     */
    public static function validate(array $aValues): array {
        $aKeys = ['name','enabled','levels','action','frequency','weekday','time','timezone'];
        if (count($aValues) !== count($aKeys) || array_diff($aKeys, array_keys($aValues))) {
            throw new \InvalidArgumentException('Invalid maintenance plan.');
        }
        $sName = is_string($aValues['name']) ? trim($aValues['name']) : '';
        if ($sName === '' || strlen($sName) > 160 || !preg_match('//u', $sName) || preg_match('/[\x00-\x1f\x7f]/', $sName) ||
            !is_bool($aValues['enabled']) || !is_array($aValues['levels']) || !array_is_list($aValues['levels']) ||
            count($aValues['levels']) < 1 || count($aValues['levels']) > 5 ||
            !in_array($aValues['action'], ['backup','delete','backup_delete'], true) ||
            !in_array($aValues['frequency'], ['daily','weekly'], true) ||
            !is_int($aValues['weekday']) || $aValues['weekday'] < 1 || $aValues['weekday'] > 7 ||
            !is_string($aValues['time']) || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $aValues['time']) ||
            !is_string($aValues['timezone']) || !in_array($aValues['timezone'], \DateTimeZone::listIdentifiers(\DateTimeZone::ALL_WITH_BC), true)) {
            throw new \InvalidArgumentException('Invalid maintenance plan.');
        }
        foreach ($aValues['levels'] as $mLevel) {
            if (!is_int($mLevel) || $mLevel < 0 || $mLevel > 4) throw new \InvalidArgumentException('Invalid maintenance plan.');
        }
        $aLevels = array_values(array_unique($aValues['levels']));
        sort($aLevels);
        return ['name'=>$sName,'enabled'=>$aValues['enabled'],'levels'=>$aLevels,'action'=>$aValues['action'],
            'frequency'=>$aValues['frequency'],'weekday'=>$aValues['weekday'],'time'=>$aValues['time'],'timezone'=>$aValues['timezone']];
    }


    // -------------------------------------------------------------------
    /**
     * Najde první budoucí termín v daném místním kalendáři.
     * Přeskočená hodina při změně času se posune vpřed; opakovaná hodina má jeden termín.
     * @param array $aValues Ověřený plán.
     * @param int $nAfter Unix čas, výsledek je přísně pozdější.
     * @return int Budoucí Unix čas, nebo nula pro vypnutý plán.
     */
    public static function next(array $aValues, int $nAfter): int {
        if (!$aValues['enabled']) return 0;
        $oZone = new \DateTimeZone($aValues['timezone']);
        $oDay = (new \DateTimeImmutable('@'.$nAfter))->setTimezone($oZone)->setTime(12,0,0);
        [$nHour,$nMinute] = array_map('intval', explode(':', $aValues['time']));
        for ($nOffset = 0; $nOffset <= 7; ++$nOffset) {
            $oDate = $oDay->modify('+'.$nOffset.' days');
            if ($aValues['frequency'] === 'weekly' && (int)$oDate->format('N') !== $aValues['weekday']) continue;
            $oDue = new \DateTimeImmutable($oDate->format('Y-m-d').' '.sprintf('%02d:%02d:00',$nHour,$nMinute), $oZone);
            if ($oDue->getTimestamp() > $nAfter) return $oDue->getTimestamp();
        }
        throw new \RuntimeException('Maintenance unavailable.');
    }
}
