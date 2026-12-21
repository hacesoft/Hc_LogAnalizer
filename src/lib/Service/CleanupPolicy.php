<?php
/** Globální volby správce a omezená rotace výhradně spravovaných záloh.
 * Předpony: o objekt, a pole, s text, n číslo, b bool.
 * 2026-12-20 / 1.0.14: výchozí politika a retence.
 * 2026-12-21 / 1.0.18: doplnění dokumentace konstruktoru.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Service;

use OCP\IConfig;

final class CleanupPolicy {
    private const APP='hc_hclogmanager';

    // -------------------------------------------------------------------
    /**
     * Inicializuje službu politiky záloh bez zápisu konfigurace.
     * @param IConfig $oConfig Konfigurace serveru.
     */
    public function __construct(private IConfig $oConfig) {}

    // -------------------------------------------------------------------
    /** Vrátí globální výchozí volby. @return array */
    public function get(): array {
        return ['backup'=>$this->oConfig->getAppValue(self::APP,'cleanup_backup','1')==='1','limit'=>max(1,min(100,(int)$this->oConfig->getAppValue(self::APP,'cleanup_limit','5')))];
    }

    // -------------------------------------------------------------------
    /** Uloží globální nastavení. @param bool $bBackup Výchozí záloha. @param int $nLimit Maximum 1–100. @return array */
    public function save(bool $bBackup,int $nLimit): array {
        if ($nLimit<1 || $nLimit>100) throw new \InvalidArgumentException('Invalid filter.');
        $this->oConfig->setAppValue(self::APP,'cleanup_backup',$bBackup?'1':'0');
        $this->oConfig->setAppValue(self::APP,'cleanup_limit',(string)$nLimit);
        return $this->get();
    }

    // -------------------------------------------------------------------
    /** Zapíše značku úspěchu. Bez značky se nic automaticky nemaže. @param string $sDirectory Privátní adresář. @return bool */
    public static function mark(string $sDirectory): bool {
        $hFile=@fopen($sDirectory.'/complete.json','xb');
        if (!$hFile) return false;
        try {
            @chmod($sDirectory.'/complete.json',0600);
            $sData=json_encode(['completed'=>time(),'order'=>microtime(true)],JSON_THROW_ON_ERROR);
            return fwrite($hFile,$sData)===strlen($sData) && fflush($hFile) && fsync($hFile);
        } finally { fclose($hFile); }
    }

    // -------------------------------------------------------------------
    /** Rotuje pouze potvrzené zálohy aktuálního logu; staré/neúspěšné obnovy nedotčené.
     * Po 24 h odstraní nezměněný původní snímek, pokud již není aktivním inode.
     * @param string $sPath Konfigurovaná cesta. @return array Bilance a případná chyba retence.
     */
    public function maintain(string $sPath): array {
        $aResult=['backups'=>0,'pruned'=>0,'recoveryPruned'=>0,'retentionWarning'=>false];
        $aManaged=[];
        clearstatcache();
        $aActive=@lstat($sPath);
        if (!$aActive || is_link($sPath)) return $aResult;
        foreach (@scandir(dirname($sPath)) ?: [] as $sName) {
            if (!preg_match('/^\.hc-clean-[a-f0-9]{24}$/D',$sName)) continue;
            $sDir=dirname($sPath).'/'.$sName;
            if (is_link($sDir) || !is_dir($sDir) || ((int)@fileperms($sDir)&0777)!==0700) continue;
            $sManifest=$sDir.'/manifest.json'; $sComplete=$sDir.'/complete.json';
            if (!self::regular($sManifest) || !self::regular($sComplete) || filesize($sManifest)>4096 || filesize($sComplete)>256) continue;
            $aManifest=json_decode((string)@file_get_contents($sManifest),true);
            $aComplete=json_decode((string)@file_get_contents($sComplete),true);
            if (!is_array($aManifest) || ($aManifest['managed'] ?? false)!==true || ($aManifest['log'] ?? '')!==basename($sPath) || !is_int($aComplete['completed'] ?? null)) continue;
            $aManaged[]=['dir'=>$sDir,'time'=>$aComplete['completed'],'order'=>(float)($aComplete['order'] ?? $aComplete['completed']),'manifest'=>$aManifest];
        }
        usort($aManaged,fn(array $aLeft,array $aRight)=>($aRight['order']<=>$aLeft['order']) ?: strcmp($aRight['dir'],$aLeft['dir']));
        $nLimit=$this->get()['limit'];
        foreach ($aManaged as $aEntry) {
            $sDir=$aEntry['dir']; $sBackup=$sDir.'/removed.log'; $sOriginal=$sDir.'/original.log';
            if (self::regular($sBackup)) {
                if ($aResult['backups'] >= $nLimit) {
                    if (@unlink($sBackup)) ++$aResult['pruned'];
                    else { ++$aResult['backups']; $aResult['retentionWarning']=true; }
                } else ++$aResult['backups'];
            }
            if ($aEntry['time']<=time()-86400 && self::regular($sOriginal)) {
                $aOriginal=@lstat($sOriginal); $aManifest=$aEntry['manifest'];
                if ($aOriginal && $aOriginal['nlink']===1 && $aOriginal['ino']===($aManifest['inode'] ?? null) && $aOriginal['dev']===($aManifest['device'] ?? null) && $aOriginal['size']===($aManifest['snapshotBytes'] ?? null) && $aOriginal['mtime']===($aManifest['mtime'] ?? null) && ($aOriginal['ino']!==$aActive['ino'] || $aOriginal['dev']!==$aActive['dev'])) {
                    // Před odstraněním ještě ověří obsah; při jakékoli změně zůstává pro správce.
                    if (hash_equals((string)($aManifest['digest'] ?? ''),(string)@hash_file('sha256',$sOriginal))) {
                        clearstatcache(true,$sOriginal);
                        $aNow=@lstat($sOriginal);
                        if ($aNow && $aNow['size']===$aOriginal['size'] && $aNow['mtime']===$aOriginal['mtime'] && $aNow['ino']===$aOriginal['ino'] && $aNow['dev']===$aOriginal['dev'] && @unlink($sOriginal)) ++$aResult['recoveryPruned'];
                    }
                }
            }
            if (!file_exists($sOriginal) && !is_link($sOriginal) && !file_exists($sBackup) && !is_link($sBackup) && count(@scandir($sDir) ?: [])===4) {
                @unlink($sDir.'/complete.json'); @unlink($sDir.'/manifest.json'); @rmdir($sDir);
            }
        }
        return $aResult;
    }

    // -------------------------------------------------------------------
    /** Bez následování symlinků kontroluje běžný soubor s jedním odkazem. @param string $sPath Cesta. @return bool */
    private static function regular(string $sPath): bool {
        if (is_link($sPath)) return false;
        $aStat=@lstat($sPath);
        return $aStat!==false && ($aStat['mode']&0170000)===0100000 && $aStat['nlink']===1;
    }
}
