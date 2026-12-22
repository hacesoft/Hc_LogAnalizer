<?php
/**
 * Čištění souborového logu. Předpony: s text, a pole, h stream, n číslo, b bool, o objekt.
 * 2026-12-18 / 1.0.8: výměna souboru s ponecháním původního inode.
 * 2026-12-20 / 1.0.14: trvalý kurzor před publikací a řízené zálohy.
 * 2026-12-20 / 1.0.9: filtry a identita řádek, ochrana před přepsáním nového logu, privátní obnovovací adresář.
 * 2026-12-21 / 1.0.23: samostatná selektivní záloha bez změny logu.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Service;

final class LogCleanup {
    private const MAX_SIZE = 67108864;
    private const MAX_LINE = 1048576;


    // -------------------------------------------------------------------
    /**
     * Ověří a normalizuje rozsah. Filtrované mazání bez skutečného filtru není povoleno.
     * @param string $sScope all, levels, filtered, selected.
     * @param array $aLevels Úrovně pro režim levels.
     * @param array $aFilters Aplikované filtry pro režim filtered.
     * @param array $aIds Identifikátory řádek pro režim selected.
     * @return array Ověřený rozsah.
     */
    public function normalizeScope(string $sScope, array $aLevels, array $aFilters, array $aIds): array {
        if (!in_array($sScope, ['all','levels','filtered','selected'], true) || !array_is_list($aLevels) || !array_is_list($aIds)) throw new \InvalidArgumentException('Invalid filter.');
        if (($sScope !== 'levels' && $aLevels !== []) || ($sScope !== 'filtered' && $aFilters !== []) || ($sScope !== 'selected' && $aIds !== [])) throw new \InvalidArgumentException('Invalid filter.');
        if ($sScope === 'levels' && (!$aLevels || count($aLevels) > 5)) throw new \InvalidArgumentException('Invalid filter.');
        foreach ($aLevels as $nLevel) if (!is_int($nLevel) || $nLevel < 0 || $nLevel > 4) throw new \InvalidArgumentException('Invalid filter.');
        if ($sScope === 'filtered') {
            $aFilters = (new LogReader())->normalize($aFilters);
            if ($aFilters['level'] === '' && count($aFilters['levels']) === 5 && $aFilters['query'] === '' && $aFilters['app'] === '' && $aFilters['from'] === '' && $aFilters['to'] === '' && !$aFilters['hc'] && $aFilters['since'] === null) throw new \InvalidArgumentException('Invalid filter.');
        }
        if ($sScope === 'selected' && (count($aIds) < 1 || count($aIds) > 50)) throw new \InvalidArgumentException('Invalid filter.');
        $aWanted = [];
        foreach ($aIds as $sId) {
            if (!is_string($sId) || !preg_match('/^\d{1,20}:\d{1,20}:\d{1,10}:[a-f0-9]{64}$/D', $sId) || isset($aWanted[$sId])) throw new \InvalidArgumentException('Invalid filter.');
            $aWanted[$sId] = true;
        }
        return ['scope'=>$sScope, 'levels'=>$aLevels, 'filters'=>$aFilters, 'ids'=>$aWanted];
    }


    // -------------------------------------------------------------------
    /**
     * Připraví dva výstupy z jediného snímku. Neplatné a dlouhé řádky při selektivním čištění zachová.
     * @param resource $hIn Vstup na začátku.
     * @param resource|null $hOut Záznamy k ponechání, null při pouhé záloze.
     * @param resource|null $hBackup Volitelná záloha odstraněných bajtů.
     * @param int $nSize Velikost snímku.
     * @param string $sIdentity Identita zdrojového inode.
     * @param array $aScope Ověřený rozsah z normalizeScope.
     * @return array Počty; chybějící označený řádek zastaví celou operaci.
     */
    public function stage($hIn, $hOut, $hBackup, int $nSize, string $sIdentity, array $aScope): array {
        if ($nSize < 0 || $nSize > self::MAX_SIZE) throw new \RuntimeException('Log exceeds live cleanup limit (64 MiB).');
        $nOffset = 0;
        $nRemoved = 0;
        $nSkipped = 0;
        $bOversize = false;
        $aWanted = $aScope['ids'];
        $oReader = new LogReader();
        $oDigest = hash_init('sha256');
        while ($nOffset < $nSize) {
            $sLine = fgets($hIn, min(self::MAX_LINE + 2, $nSize - $nOffset + 1));
            if ($sLine === false || $sLine === '') throw new \RuntimeException('Log changed. Refresh the list.');
            hash_update($oDigest, $sLine);
            $bEnd = str_ends_with($sLine, "\n");
            $bValid = !$bOversize && $bEnd && strlen($sLine) <= self::MAX_LINE + 1;
            $sRaw = $bEnd ? substr($sLine, 0, -1) : $sLine;
            $aRow = $bValid ? json_decode(rtrim($sRaw, "\r"), true, 128, JSON_INVALID_UTF8_SUBSTITUTE) : null;
            $bValid = is_array($aRow) && is_int($aRow['level'] ?? null) && $aRow['level'] >= 0 && $aRow['level'] <= 4;
            $bRemove = $aScope['scope'] === 'all';
            if ($bValid && !$bRemove) {
                if ($aScope['scope'] === 'levels') $bRemove = in_array($aRow['level'], $aScope['levels'], true);
                elseif ($aScope['scope'] === 'filtered') $bRemove = $oReader->matches($aRow, $sRaw, $aScope['filters']);
                elseif ($aScope['scope'] === 'selected') {
                    $sId = $sIdentity . ':' . $nOffset . ':' . hash('sha256', $sRaw);
                    $bRemove = isset($aWanted[$sId]);
                    if ($bRemove) unset($aWanted[$sId]);
                }
            }
            $nOffset += strlen($sLine);
            if (!$bEnd && $nOffset === $nSize) throw new \RuntimeException('Incomplete log record. Refresh and retry.');
            if ($bRemove) {
                if ($hBackup !== null) $this->write($hBackup, $sLine);
                if ($bEnd || $nOffset === $nSize) ++$nRemoved;
            } else {
                if ($hOut !== null) $this->write($hOut, $sLine);
                if (!$bValid && ($bEnd || $nOffset === $nSize)) ++$nSkipped;
            }
            $bOversize = !$bEnd;
        }
        if ($aWanted) throw new \RuntimeException('Log changed. Refresh the list.');
        return ['removed'=>$nRemoved,'skipped'=>$nSkipped,'digest'=>hash_final($oDigest)];
    }


    // -------------------------------------------------------------------
    /**
     * Porovná identitu a stav logu proti otevřenému snímku; symbolické odkazy odmítne.
     * @param string $sPath Cesta logu.
     * @param array $aBefore Původní fstat.
     * @return bool Shodný soubor a velikost.
     */
    private function unchanged(string $sPath, array $aBefore): bool {
        clearstatcache(true, $sPath);
        $aNow = @lstat($sPath);
        return $aNow !== false && ($aNow['mode'] & 0170000) === 0100000 && $aNow['ino'] === $aBefore['ino'] && $aNow['dev'] === $aBefore['dev'] && $aNow['size'] === $aBefore['size'] && $aNow['mtime'] === $aBefore['mtime'] && $aNow['ctime'] === $aBefore['ctime'];
    }


    // -------------------------------------------------------------------
    /**
     * Experimentální fyzické čištění. Přesune původní log do privátního adresáře a připojí nový pouze pokud cílová cesta neexistuje.
     * Zapisovač Nextcloudu nesdílí zámek; pozdní zápisy zůstanou v souboru obnovy.
     * @param string $sPath Cesta výhradně z konfigurace serveru.
     * @param string $sScope Rozsah.
     * @param array $aLevels Úrovně.
     * @param bool $bBackup Volitelná selektivní záloha.
     * @param array $aFilters Aplikované filtry.
     * @param array $aIds Identita označených záznamů.
     * @return array Stav čištění, relativní cesta obnovy a velikost snímku.
     */
    public function clean(string $sPath, string $sScope, array $aLevels, bool $bBackup, array $aFilters = [], array $aIds = [], ?callable $fnBeforePublish = null): array {
        $aScope = $this->normalizeScope($sScope, $aLevels, $aFilters, $aIds);
        if (!str_starts_with($sPath, '/') || is_link($sPath) || !is_file($sPath)) throw new \RuntimeException('Log file is unavailable.');
        $hIn = @fopen($sPath, 'rb');
        if ($hIn === false) throw new \RuntimeException('Log file is unavailable.');
        $sDir = dirname($sPath) . '/.hc-clean-' . bin2hex(random_bytes(12));
        $sTemp = $sDir . '/new.log';
        $sRecovery = $sDir . '/original.log';
        $sBackup = $sDir . '/removed.log';
        $sProbe = $sDir . '/probe';
        $sManifest = $sDir . '/manifest.json';
        $hOut = $hBackup = null;
        $bDir = $bMoved = $bCommitted = false;
        $bMarkFailed = false;
        try {
            if (!@flock($hIn, LOCK_EX | LOCK_NB)) throw new \RuntimeException('Cleanup already running.');
            $aBefore = fstat($hIn);
            if ($aBefore === false || !$this->unchanged($sPath, $aBefore) || $aBefore['nlink'] !== 1) throw new \RuntimeException('Log changed. Refresh the list.');
            if ($aBefore['size'] > self::MAX_SIZE) throw new \RuntimeException('Log exceeds live cleanup limit (64 MiB).');
            if (!@mkdir($sDir, 0700)) throw new \RuntimeException('Cannot open cleanup files.');
            $bDir = true;
            if ((fileperms($sDir) & 0777) !== 0700) throw new \RuntimeException('Cannot open cleanup files.');
            $hOut = @fopen($sTemp, 'x+b');
            if (!$hOut) throw new \RuntimeException('Cannot open cleanup files.');
            if ($bBackup) {
                $hBackup = @fopen($sBackup, 'xb');
                if (!$hBackup || !@chmod($sBackup, 0600)) throw new \RuntimeException('Cannot open backup.');
            }
            $aResult = $this->stage($hIn, $hOut, $hBackup, $aBefore['size'], $aBefore['dev'] . ':' . $aBefore['ino'], $aScope);
            $sDigest = $aResult['digest'];
            unset($aResult['digest']);
            if (!$aResult['removed']) return $aResult + ['status'=>'ok','backup'=>null,'recovery'=>null,'snapshotBytes'=>$aBefore['size']];
            if (!fflush($hOut) || !fsync($hOut) || ($hBackup && (!fflush($hBackup) || !fsync($hBackup)))) throw new \RuntimeException('Cannot flush cleanup files.');
            $aTempStat = fstat($hOut);
            if ($aTempStat === false || $aTempStat['uid'] !== $aBefore['uid'] || ($aTempStat['gid'] !== $aBefore['gid'] && !@chgrp($sTemp, $aBefore['gid'])) || !@chmod($sTemp, $aBefore['mode'] & 0777)) throw new \RuntimeException('Cannot preserve log permissions.');
            // Ověří podporu hardlinku ještě před jakýmkoli přesunem aktivního souboru.
            if (!@link($sTemp, $sProbe) || !@unlink($sProbe)) throw new \RuntimeException('Cannot retain recovery file.');
            $hManifest = @fopen($sManifest, 'xb');
            if (!$hManifest) throw new \RuntimeException('Cannot open cleanup files.');
            try {
                $this->write($hManifest, json_encode(['log'=>basename($sPath),'snapshotBytes'=>$aBefore['size'],'device'=>$aBefore['dev'],'inode'=>$aBefore['ino'],'managed'=>$fnBeforePublish!==null,'mtime'=>$aBefore['mtime'],'digest'=>$sDigest], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE) . "\n");
                if (!fflush($hManifest) || !fsync($hManifest)) throw new \RuntimeException('Cannot flush cleanup files.');
            } finally { fclose($hManifest); }
            $oDigest = hash_init('sha256');
            if (!rewind($hIn) || hash_update_stream($oDigest, $hIn, $aBefore['size']) !== $aBefore['size'] || !hash_equals($sDigest, hash_final($oDigest)) || !$this->unchanged($sPath, $aBefore)) throw new \RuntimeException('Log changed. Refresh the list.');
            if ($fnBeforePublish !== null) $fnBeforePublish($hIn,$aBefore,$hOut,$aTempStat,$sRecovery);
            if (!$this->unchanged($sPath,$aBefore)) throw new \RuntimeException('Log changed. Refresh the list.');
            if (!@rename($sPath, $sRecovery)) throw new \RuntimeException('Cannot retain recovery file.');
            $bMoved = true;
            clearstatcache(true, $sRecovery);
            $aMoved = @lstat($sRecovery);
            // Nesnažíme se přepsat log případně vytvořený zapisovačem nebo rotací.
            if ($aMoved !== false && ($aMoved['mode'] & 0170000) === 0100000 && $aMoved['ino'] === $aBefore['ino'] && $aMoved['dev'] === $aBefore['dev'] && $aMoved['size'] === $aBefore['size'] && @link($sTemp, $sPath)) {
                $bCommitted = true;
                if ($fnBeforePublish !== null) $bMarkFailed = !CleanupPolicy::mark($sDir);
            } else {
                // Obnovíme původní cestu jen pokud ji mezitím nikdo nevytvořil; obnovovací kopii vždy zachováme.
                if ($aMoved !== false && ($aMoved['mode'] & 0170000) === 0100000) @link($sRecovery, $sPath);
                return ['status'=>'interrupted','removed'=>0,'skipped'=>$aResult['skipped'],'backup'=>null,'recovery'=>basename($sDir).'/original.log','snapshotBytes'=>$aBefore['size']];
            }
            return $aResult + ['status'=>'ok','backup'=>$bBackup ? basename($sDir).'/removed.log' : null,'recovery'=>basename($sDir).'/original.log','snapshotBytes'=>$aBefore['size'],'retentionWarning'=>$bMarkFailed];
        } finally {
            foreach ([$hIn,$hOut,$hBackup] as $hFile) if (is_resource($hFile)) fclose($hFile);
            if ($bDir) {
                foreach ([$sTemp,$sProbe] as $sFile) if (is_file($sFile)) @unlink($sFile);
                if (!$bCommitted && is_file($sBackup)) @unlink($sBackup);
                if (!$bMoved) {
                    if (is_file($sManifest)) @unlink($sManifest);
                    @rmdir($sDir);
                }
            }
        }
    }


    // -------------------------------------------------------------------
    /**
     * Vytvoří samostatnou spravovanou zálohu pouze zvolených úrovní.
     * Stejná validace snímku, správné soukromé soubory a retence; aktivní log se neotvírá k zápisu.
     * @param string $sPath Serverem konfigurovaný log.
     * @param array $aLevels Vybrané úrovně.
     * @return array Stav a bilance; removed je vždy nula.
     */
    public function backup(string $sPath, array $aLevels): array {
        $aScope = $this->normalizeScope('levels',$aLevels,[],[]);
        if (!str_starts_with($sPath,'/') || is_link($sPath) || !is_file($sPath)) throw new \RuntimeException('Log file is unavailable.');
        $hIn = @fopen($sPath,'rb');
        if (!$hIn) throw new \RuntimeException('Log file is unavailable.');
        $sDir = dirname($sPath).'/.hc-clean-'.bin2hex(random_bytes(12));
        $sBackup = $sDir.'/removed.log';
        $sManifest = $sDir.'/manifest.json';
        $hBackup = $hManifest = null;
        $bDir = $bCommitted = false;
        try {
            if (!@flock($hIn,LOCK_SH | LOCK_NB)) throw new \RuntimeException('Cleanup already running.');
            $aBefore = fstat($hIn);
            if (!$aBefore || !$this->unchanged($sPath,$aBefore) || $aBefore['nlink'] !== 1) throw new \RuntimeException('Log changed. Refresh the list.');
            if ($aBefore['size'] > self::MAX_SIZE) throw new \RuntimeException('Log exceeds live cleanup limit (64 MiB).');
            if (!@mkdir($sDir,0700)) throw new \RuntimeException('Cannot open backup.');
            $bDir = true;
            if ((fileperms($sDir) & 0777) !== 0700) throw new \RuntimeException('Cannot open backup.');
            $hBackup = @fopen($sBackup,'xb');
            if (!$hBackup || !@chmod($sBackup,0600)) throw new \RuntimeException('Cannot open backup.');
            $aResult = $this->stage($hIn,null,$hBackup,$aBefore['size'],$aBefore['dev'].':'.$aBefore['ino'],$aScope);
            $nMatched = $aResult['removed'];
            $aOutput = ['status'=>'ok','matched'=>$nMatched,'removed'=>0,'skipped'=>$aResult['skipped'],'backup'=>null,'recovery'=>null,'snapshotBytes'=>$aBefore['size'],'retentionWarning'=>false];
            if (!$nMatched) return $aOutput;
            if (!fflush($hBackup) || !fsync($hBackup)) throw new \RuntimeException('Cannot flush cleanup files.');
            $oDigest = hash_init('sha256');
            if (!rewind($hIn) || hash_update_stream($oDigest,$hIn,$aBefore['size']) !== $aBefore['size'] ||
                !hash_equals($aResult['digest'],hash_final($oDigest)) || !$this->unchanged($sPath,$aBefore)) throw new \RuntimeException('Log changed. Refresh the list.');
            $hManifest = @fopen($sManifest,'xb');
            if (!$hManifest || !@chmod($sManifest,0600)) throw new \RuntimeException('Cannot open backup.');
            $this->write($hManifest,json_encode(['log'=>basename($sPath),'snapshotBytes'=>$aBefore['size'],'managed'=>true,
                'device'=>$aBefore['dev'],'inode'=>$aBefore['ino'],'mtime'=>$aBefore['mtime'],'digest'=>$aResult['digest'],'kind'=>'backup'],JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)."\n");
            if (!fflush($hManifest) || !fsync($hManifest)) throw new \RuntimeException('Cannot flush cleanup files.');
            // Uchovat platný výstup i při selhání značky; bez značky ho retence nemaže.
            $bCommitted = true;
            if (!CleanupPolicy::mark($sDir)) {
                @unlink($sDir.'/complete.json');
                $aOutput['retentionWarning'] = true;
            }
            $aOutput['backup'] = basename($sDir).'/removed.log';
            return $aOutput;
        } finally {
            foreach ([$hIn,$hBackup,$hManifest] as $hFile) if (is_resource($hFile)) fclose($hFile);
            if ($bDir && !$bCommitted) {
                foreach ([$sBackup,$sManifest] as $sFile) if (is_file($sFile)) @unlink($sFile);
                @rmdir($sDir);
            }
        }
    }


    // -------------------------------------------------------------------
    /** Zapíše celý blok nebo vyvolá chybu. @param resource $hFile Stream. @param string $sLine Blok. @return void */
    private function write($hFile, string $sLine): void {
        if (fwrite($hFile, $sLine) !== strlen($sLine)) throw new \RuntimeException('Cannot write cleanup file.');
    }
}
