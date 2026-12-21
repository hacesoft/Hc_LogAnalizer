<?php
/**
 * Čtení JSONL od konce souboru po blocích; omezená paměť, bez změn logu.
 * Předpony: s řetězec, n číslo, a pole, h stream, b bool, m smíšený typ.
 * 2026-12-18 / 1.0.0: první verze.
 * 2026-12-18 / 1.0.2: kombinace několika viditelných úrovní.
 * 2026-12-18 / 1.0.3: navazující kurzor uvnitř nadlimitního řádku, počty po blocích.
 * 2026-12-18 / 1.0.5: přesné časové hranice rychlých filtrů.
 
 * 2026-12-18 / 1.0.6: počty podle filtrů a rozšířené časové předvolby.
 * 2026-12-20 / 1.0.9: identifikátory fyzických řádek a sdílené ověření filtrů.
 * 2026-12-21 / 1.0.22: rozpoznání souvisejících aplikací a společný filtr chyb. */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Service;

use InvalidArgumentException;
use RuntimeException;

final class LogReader {
    private const BLOCK = 65536;
    private const MAX_LINE = 1048576;
    private const SCAN = 8388608;
    private const MAX_PAYLOAD = 2097152;
    private const LIMIT = 50;

    // -------------------------------------------------------------------
    /**
     * Ověří filtry bez předávání SQL nebo regulárních výrazů od klienta.
     * @param array $aFilters Filtry uživatele.
     * @return array Normalizované filtry.
     */
    public function normalize(array $aFilters): array {
        $aResult = [];
        foreach (['query', 'app', 'from', 'to', 'level'] as $sKey) {
            $mValue = $aFilters[$sKey] ?? '';
            if (!is_string($mValue) || strlen($mValue) > 500) {
                throw new InvalidArgumentException('Invalid filter.');
            }
            $aResult[$sKey] = trim($mValue);
        }
        if ($aResult['level'] !== '' && !in_array($aResult['level'], ['0','1','2','3','4','errors'], true)) {
            throw new InvalidArgumentException('Invalid filter.');
        }
        $aResult['levels'] = $aFilters['levels'] ?? [0,1,2,3,4];
        if (!is_array($aResult['levels']) || !array_is_list($aResult['levels']) ||
            count($aResult['levels']) < 1 || count($aResult['levels']) > 5) {
            throw new InvalidArgumentException('Invalid filter.');
        }
        foreach ($aResult['levels'] as $mLevel) {
            if (!is_int($mLevel) || $mLevel < 0 || $mLevel > 4) {
                throw new InvalidArgumentException('Invalid filter.');
            }
        }
        $aResult['levels'] = array_values(array_unique($aResult['levels']));
        foreach (['from', 'to'] as $sKey) {
            if ($aResult[$sKey] !== '') {
                $sDate = $aResult[$sKey];
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $sDate) || !checkdate((int)substr($sDate,5,2),(int)substr($sDate,8,2),(int)substr($sDate,0,4))) {
                    throw new InvalidArgumentException('Invalid filter.');
                }
            }
        }
        if ($aResult['from'] !== '' && $aResult['to'] !== '' && $aResult['from'] > $aResult['to']) {
            throw new InvalidArgumentException('Invalid filter.');
        }
        $aResult['since'] = $aFilters['since'] ?? null;
        $aResult['until'] = $aFilters['until'] ?? null;
        // Přesný interval je polouzavřený [since, until); alternativou
        // zůstává původní ruční zadání kalendářních dat v UTC.
        if ($aResult['since'] !== null || $aResult['until'] !== null) {
            if (!is_int($aResult['since']) || !is_int($aResult['until']) ||
                $aResult['since'] < 0 || $aResult['until'] > 253402300799 ||
                $aResult['since'] >= $aResult['until'] ||
                $aResult['from'] !== '' || $aResult['to'] !== '') {
                throw new InvalidArgumentException('Invalid filter.');
            }
        }
        $aResult['hc'] = ($aFilters['hc'] ?? false) === true;
        return $aResult;
    }

    // -------------------------------------------------------------------
    /**
     * Vrátí normalizované ID aplikace HaCeSOFT, pouze z platného identifikátoru.
     * @param mixed $mValue Možný identifikátor.
     * @return string ID, nebo prázdný řetězec.
     */
    private function hcId(mixed $mValue): string {
        return is_string($mValue) && preg_match('~^hc_[a-z0-9_-]{1,125}$~iD', $mValue) === 1
            ? strtolower($mValue) : '';
    }


    // -------------------------------------------------------------------
    /**
     * Rozpozná související aplikace z původního ID, cesty požadavku a výjimky.
     * Neprohledává volný text, argumenty výjimky ani parametry URL.
     * @param array $aRecord Původní záznam.
     * @return array Seznam jedinečných ID, nikoli určení výhradního viníka.
     */
    public function relatedHcApps(array $aRecord): array {
        $aIds = [];
        $sId = $this->hcId($aRecord['app'] ?? null);
        if ($sId !== '') $aIds[$sId] = true;
        $mUrl = $aRecord['url'] ?? null;
        if (is_string($mUrl) && str_starts_with($mUrl, '/') && !str_starts_with($mUrl, '//')) {
            $sPath = parse_url($mUrl, PHP_URL_PATH);
            // Pouze cesta aplikačního požadavku; ne WebDAV ani souborový obsah.
            if (is_string($sPath) &&
                preg_match('~^/(?:[^/]+/)*?apps/([^/]+)(?:/|$)~', $sPath, $aMatch) === 1 &&
                preg_match('~/(?:remote\.php|public\.php|ocs(?:/|$)|dav(?:/|$)|files(?:/|$))~i', substr($sPath, 0, strpos($sPath, '/apps/'))) !== 1) {
                $sId = $this->hcId($aMatch[1]);
                if ($sId !== '') $aIds[$sId] = true;
            }
        }
        $mException = $aRecord['exception'] ?? $aRecord['Exception'] ?? null;
        // Dekódování JSON má omezenou hloubku; ochrana také při přímém volání.
        for ($nDepth = 0; is_array($mException) && $nDepth < 128; ++$nDepth) {
            $sId = $this->hcFileId($mException['File'] ?? $mException['file'] ?? null);
            if ($sId !== '') $aIds[$sId] = true;
            $mTrace = $mException['Trace'] ?? $mException['trace'] ?? null;
            if (is_array($mTrace)) {
                foreach ($mTrace as $mFrame) {
                    if (!is_array($mFrame)) continue;
                    $sId = $this->hcFileId($mFrame['file'] ?? $mFrame['File'] ?? null);
                    if ($sId !== '') $aIds[$sId] = true;
                }
            }
            $mException = $mException['Previous'] ?? $mException['previous'] ?? null;
        }
        return array_keys($aIds);
    }


    // -------------------------------------------------------------------
    /**
     * Zjistí ID z cesty zdrojového souboru v adresáři aplikací Nextcloudu.
     * @param mixed $mFile Cesta ze strukturovaného pole výjimky.
     * @return string ID aplikace, nebo prázdný řetězec.
     */
    private function hcFileId(mixed $mFile): string {
        if (!is_string($mFile)) return '';
        $sFile = str_replace('\\', '/', $mFile);
        return preg_match('~/(?:custom_apps|apps)/([^/]+)/[^/].*$~D', $sFile, $aMatch) === 1
            ? $this->hcId($aMatch[1]) : '';
    }


    // -------------------------------------------------------------------
    /**
     * Posoudí záznam proti filtrům; data se porovnávají v UTC.
     * @param array $aRecord Záznam logu.
     * @param string $sRaw Originální řádka.
     * @param array $aFilters Normalizované filtry.
     * @return bool Shoda.
     */
    public function matches(array $aRecord, string $sRaw, array $aFilters): bool {
        if (!in_array($aRecord['level'] ?? null, $aFilters['levels'], true)) return false;
        if ($aFilters['level'] === 'errors') {
            if (!in_array($aRecord['level'], [3,4], true)) return false;
        } elseif ($aFilters['level'] !== '' && (string)$aRecord['level'] !== $aFilters['level']) return false;
        $sApp = is_string($aRecord['app'] ?? null) ? $aRecord['app'] : '';
        $sHcId = $this->hcId($aFilters['app']);
        $aRelated = ($aFilters['hc'] || $sHcId !== '') ? $this->relatedHcApps($aRecord) : [];
        if ($aFilters['app'] !== '' && strcasecmp($sApp, $aFilters['app']) !== 0 &&
            ($sHcId === '' || !in_array($sHcId, $aRelated, true))) return false;
        if ($aFilters['hc'] && $aRelated === []) return false;
        if ($aFilters['query'] !== '' && stripos($sRaw, $aFilters['query']) === false) return false;
        if ($aFilters['from'] !== '' || $aFilters['to'] !== '' || $aFilters['since'] !== null) {
            $sTime = is_string($aRecord['time'] ?? null) ? $aRecord['time'] : '';
            $nTime = $sTime === '' ? false : strtotime($sTime);
            if ($nTime === false) return false;
            if ($aFilters['since'] !== null &&
                ($nTime < $aFilters['since'] || $nTime >= $aFilters['until'])) return false;
            $sDate = gmdate('Y-m-d', $nTime);
            if ($aFilters['from'] !== '' && $sDate < $aFilters['from']) return false;
            if ($aFilters['to'] !== '' && $sDate > $aFilters['to']) return false;
        }
        return true;
    }

    // -------------------------------------------------------------------
    /**
     * Načte stránku z konce logu; kurzor obsahuje identitu souboru a hranici řádky.
     * @param string $sPath Správcem konfigurovaná cesta, nikoliv vstup klienta.
     * @param array $aFilters Filtry.
     * @param string $sCursor Prázdný nebo kurzor předchozí stránky.
     * @return array Záznamy, kurzor, velikost souboru a počet přeskočených řádek.
     */
    public function page(string $sPath, array $aFilters = [], string $sCursor = ''): array {
        $aFilters = $this->normalize($aFilters);
        if (!str_starts_with($sPath, '/') || is_link($sPath) || !is_file($sPath) || !is_readable($sPath)) {
            throw new RuntimeException('Log file is unavailable.');
        }
        $hFile = @fopen($sPath, 'rb');
        if ($hFile === false) throw new RuntimeException('Log file is unavailable.');
        try {
            $aStat = fstat($hFile);
            if ($aStat === false || ($aStat['mode'] & 0170000) !== 0100000) throw new RuntimeException('Log file is unavailable.');
            $sIdentity = $aStat['dev'] . ':' . $aStat['ino'];
            $nSize = $aStat['size'];
            $nEnd = $nSize;
            $bResumeOversize = false;
            if ($sCursor !== '') {
                if (!preg_match('/^(\d+:\d+):(\d+)(:skip)?$/D', $sCursor, $aMatch) || $aMatch[1] !== $sIdentity || (int)$aMatch[2] > $nSize) {
                    throw new RuntimeException('Log changed. Refresh the list.');
                }
                $nEnd = (int)$aMatch[2];
                $bResumeOversize = isset($aMatch[3]);
                if ($nEnd > 0 && !$bResumeOversize) {
                    fseek($hFile, $nEnd - 1);
                    if (fgetc($hFile) !== "\n") throw new RuntimeException('Log changed. Refresh the list.');
                }
            }
            $nPosition = $nEnd;
            $nBoundary = $nEnd;
            $sCarry = '';
            $bOversize = $bResumeOversize;
            $bResumeOversize = false;
            $bTail = $sCursor === '';
            $nSkipped = 0;
            $aRows = [];
            $aRelatedApps = [];
            $aRecordIds = [];
            $nPayload = 0;
            $bStop = false;
            while ($nPosition > 0 && !$bStop) {
                $nStart = max(0, $nPosition - self::BLOCK);
                fseek($hFile, $nStart);
                $sBlock = fread($hFile, $nPosition - $nStart);
                if ($sBlock === false || strlen($sBlock) !== $nPosition - $nStart) throw new RuntimeException('Log changed. Refresh the list.');
                $aParts = explode("\n", $sBlock);
                $nPart = count($aParts) - 1;
                $nBase = $nPosition - strlen($aParts[$nPart]);
                for (; $nPart >= 0; --$nPart) {
                    $sPart = $aParts[$nPart];
                    if ($nPart === count($aParts) - 1) {
                        if (!$bOversize && strlen($sPart) + strlen($sCarry) <= self::MAX_LINE) $sPart .= $sCarry;
                        else $bOversize = true;
                    } else {
                        $nBase -= strlen($sPart) + 1;
                    }
                    if ($nPart === 0 && $nStart > 0) {
                        $sCarry = $bOversize ? '' : $sPart;
                        break;
                    }
                    $nNext = $nBase;
                    // První segment od konce bez zakončovacího LF může být stále zapisován.
                    if ($bTail) {
                        $bTail = false;
                        if ($sPart !== '' || $bOversize) ++$nSkipped;
                    } elseif ($bOversize) {
                        ++$nSkipped;
                    } elseif ($sPart !== '') {
                        $aRecord = json_decode(rtrim($sPart, "\r"), true, 128, JSON_INVALID_UTF8_SUBSTITUTE);
                        if (!is_array($aRecord) || !isset($aRecord['level']) || !is_int($aRecord['level']) || $aRecord['level'] < 0 || $aRecord['level'] > 4) {
                            ++$nSkipped;
                        } elseif ($this->matches($aRecord, $sPart, $aFilters)) {
                            if (count($aRows) >= self::LIMIT || $nPayload + strlen($sPart) > self::MAX_PAYLOAD) {
                                $bStop = true;
                                break;
                            }
                            $aRows[] = $aRecord;
                            $aRelatedApps[] = $this->relatedHcApps($aRecord);
                            $aRecordIds[] = $sIdentity . ':' . $nBase . ':' . hash('sha256', $sPart);
                            $nPayload += strlen($sPart);
                        }
                    }
                    $nBoundary = $nNext;
                    $sCarry = '';
                    $bOversize = false;
                    if ($nEnd - $nBoundary >= self::SCAN && $nBoundary > 0) {
                        $bStop = true;
                        break;
                    }
                }
                $nPosition = $nStart;
                if (!$bStop && $nEnd - $nPosition > self::SCAN * 2) {
                    // U extrémně dlouhé řádky se vrátíme do staršího bloku
                    // v režimu přeskočení až k její skutečné hranici.
                    if (!$bOversize || $nPosition === 0) throw new RuntimeException('Log changed. Refresh the list.');
                    $nBoundary = $nPosition;
                    $bResumeOversize = true;
                    $bStop = true;
                }
            }
            // Kontrola proti rotaci a zkrácení během čtení.
            clearstatcache(true, $sPath);
            $aCurrent = @stat($sPath);
            if ($aCurrent === false || $aCurrent['dev'] !== $aStat['dev'] || $aCurrent['ino'] !== $aStat['ino'] || $aCurrent['size'] < $nSize) {
                throw new RuntimeException('Log changed. Refresh the list.');
            }
            return ['rows' => $aRows, 'relatedApps' => $aRelatedApps, 'recordIds' => $aRecordIds, 'next' => $nBoundary > 0 ? $sIdentity . ':' . $nBoundary . ($bResumeOversize ? ':skip' : '') : '', 'size' => $nSize, 'skipped' => $nSkipped];
        } finally {
            fclose($hFile);
        }
    }

    // -------------------------------------------------------------------
    /**
     * Sečte validní úrovně v omezeném úseku původní velikosti logu. Při dalším
     * volání navazuje na stejný soubor; nadlimitní řádku přeskočí bez alokace celého obsahu.
     * @param string $sPath Cesta z konfigurace správce.
     * @param string $sCursor Prázdný nebo identita, velikost, pozice a stav přeskočení.
     * @param array $aFilters Filtry mimo úroveň.
     * @return array Dílčí počty, přeskočené řádky, postup a navazující kurzor.
     */
    public function counts(string $sPath, string $sCursor = '', array $aFilters = []): array {
        $aFilters['level'] = '';
        $aFilters['levels'] = [0,1,2,3,4];
        $aFilters = $this->normalize($aFilters);
        if (!str_starts_with($sPath, '/') || is_link($sPath) || !is_file($sPath) || !is_readable($sPath)) {
            throw new RuntimeException('Log file is unavailable.');
        }
        $hFile = @fopen($sPath, 'rb');
        if ($hFile === false) throw new RuntimeException('Log file is unavailable.');
        try {
            $aStat = fstat($hFile);
            if ($aStat === false || ($aStat['mode'] & 0170000) !== 0100000) throw new RuntimeException('Log file is unavailable.');
            $sIdentity = $aStat['dev'] . ':' . $aStat['ino'];
            $nSnapshot = $aStat['size'];
            $nPosition = 0;
            $bDiscard = false;
            if ($sCursor !== '') {
                if (!preg_match('/^(\d+:\d+):(\d+):(\d+):([01])$/D', $sCursor, $aMatch) ||
                    $aMatch[1] !== $sIdentity || (int)$aMatch[2] > $nSnapshot || (int)$aMatch[3] > (int)$aMatch[2]) {
                    throw new RuntimeException('Log changed. Refresh the list.');
                }
                $nSnapshot = (int)$aMatch[2];
                $nPosition = (int)$aMatch[3];
                $bDiscard = $aMatch[4] === '1';
            }
            if (fseek($hFile, $nPosition) !== 0) throw new RuntimeException('Log changed. Refresh the list.');
            $nStart = $nPosition;
            $aCounts = [0,0,0,0,0];
            $nSkipped = 0;
            while ($nPosition < $nSnapshot && $nPosition - $nStart < self::SCAN) {
                $sLine = fgets($hFile, min(self::MAX_LINE + 2, $nSnapshot - $nPosition + 1));
                if ($sLine === false || $sLine === '') throw new RuntimeException('Log changed. Refresh the list.');
                $nPosition += strlen($sLine);
                if (!str_ends_with($sLine, "\n")) {
                    $bDiscard = true;
                    if ($nPosition === $nSnapshot) ++$nSkipped;
                    continue;
                }
                if ($bDiscard || strlen($sLine) > self::MAX_LINE + 1) {
                    ++$nSkipped;
                } else {
                    $sLine = rtrim($sLine, "\r\n");
                    if ($sLine !== '') {
                        $aRecord = json_decode($sLine, true, 128, JSON_INVALID_UTF8_SUBSTITUTE);
                        $mLevel = is_array($aRecord) ? ($aRecord['level'] ?? null) : null;
                        if (!is_int($mLevel) || $mLevel < 0 || $mLevel > 4) ++$nSkipped;
                        elseif ($this->matches($aRecord, $sLine, $aFilters)) ++$aCounts[$mLevel];
                    }
                }
                $bDiscard = false;
            }
            clearstatcache(true, $sPath);
            $aCurrent = @stat($sPath);
            if ($aCurrent === false || $aCurrent['dev'] !== $aStat['dev'] || $aCurrent['ino'] !== $aStat['ino'] || $aCurrent['size'] < $nSnapshot) {
                throw new RuntimeException('Log changed. Refresh the list.');
            }
            return [
                'counts' => $aCounts,
                'skipped' => $nSkipped,
                'scanned' => $nPosition,
                'size' => $nSnapshot,
                'next' => $nPosition < $nSnapshot ? $sIdentity . ':' . $nSnapshot . ':' . $nPosition . ':' . (int)$bDiscard : '',
            ];
        } finally {
            fclose($hFile);
        }
    }

}
