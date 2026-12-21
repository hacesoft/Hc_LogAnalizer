<?php
/**
 * Regrese rozsahů, fyzických identifikátorů a zápisu; test pouze do soukromých dočasných souborů.
 * Předpony: s text, a pole, n číslo, o objekt, h stream, b bool.
 * 2026-12-18 / 1.0.8: základní čištění.
 * 2026-12-20 / 1.0.9: přesný výběr, filtry, odmítnutí zastaralého řádku, nečitelné záznamy, test linuxového hardlinku.
 * 2026-12-21 / 1.0.22: rozsah společného filtru a souvisejících aplikací.
 */
declare(strict_types=1);
require __DIR__.'/../src/lib/Service/LogReader.php';
require __DIR__.'/../src/lib/Service/LogCleanup.php';
use OCA\HcHclogmanager\Service\LogCleanup;
use OCA\HcHclogmanager\Service\LogReader;


// -------------------------------------------------------------------
/** Ověří tvrzení. @param bool $bOk Podmínka. @param string $sMessage Popis. @return void */
function fnCheck(bool $bOk, string $sMessage): void {
    if (!$bOk) throw new RuntimeException($sMessage);
}


// -------------------------------------------------------------------
/** Připraví čištění do dočasných streamů a vrátí jeho výstupy. @param string $sPath Snímek. @param array $aScope Rozsah. @return array Výsledek, zachované a odstraněné bajty. */
function fnStage(string $sPath, array $aScope): array {
    $hIn = fopen($sPath, 'rb'); $hOut = tmpfile(); $hBackup = tmpfile();
    try {
        $aStat = fstat($hIn);
        $aResult = (new LogCleanup())->stage($hIn,$hOut,$hBackup,$aStat['size'],$aStat['dev'].':'.$aStat['ino'],$aScope);
        rewind($hOut); rewind($hBackup);
        return [$aResult,stream_get_contents($hOut),stream_get_contents($hBackup)];
    } finally { foreach ([$hIn,$hOut,$hBackup] as $hFile) fclose($hFile); }
}

$sDir=sys_get_temp_dir().'/hc-test-'.bin2hex(random_bytes(6)); mkdir($sDir,0700); $sPath=$sDir.'/nextcloud.log';
try {
    $oCleanup = new LogCleanup();
    $oReader = new LogReader();
    $sInfo = "{\"level\":1,\"app\":\"hc_test\",\"time\":\"2026-12-19T12:00:00Z\"}\n";
    $sError = "{\"level\":3,\"app\":\"hc_test\",\"time\":\"2026-12-19T12:00:00Z\"}\n";
    $sOther = "{\"level\":1,\"app\":\"other\",\"time\":\"2026-12-20T12:00:00Z\"}\n";
    $sBroken = "invalid\n";
    // Překročení bloku čtečky i maximální délky log řádku.
    $sLarge = json_encode(['level'=>1,'message'=>str_repeat('x',100000)])."\n";
    $sHuge = str_repeat('z',1100000)."\n";
    $sOriginal = $sInfo.$sError.$sLarge.$sInfo.$sOther.$sBroken.$sHuge;
    file_put_contents($sPath,$sOriginal);
    $sRelated = json_encode(['level'=>4,'app'=>'index','exception'=>['Trace'=>[['file'=>'/srv/nextcloud/custom_apps/hc_test/lib/Test.php']]]])."\n";
    $sUnrelated = json_encode(['level'=>3,'app'=>'index','message'=>'hc_test'])."\n";
    file_put_contents($sPath,$sInfo.$sError.$sRelated.$sUnrelated.$sBroken);
    [$aResult,$sKept,$sRemoved] = fnStage($sPath,$oCleanup->normalizeScope('filtered',[],['app'=>'hc_test','hc'=>true,'level'=>'errors'],[]));
    fnCheck($sKept === $sInfo.$sUnrelated.$sBroken && $sRemoved === $sError.$sRelated,'filtered cleanup respects combined severity and structured app evidence');
    file_put_contents($sPath,$sOriginal);
    $aPage = $oReader->page($sPath);
    fnCheck(count($aPage['recordIds'])===5 && count(array_unique($aPage['recordIds']))===5,'identities match rows, duplicates distinct');
    // Odstranit pouze druhý shodný info řádek a dlouhý validní řádek.
    [$aResult,$sKept,$sRemoved] = fnStage($sPath,$oCleanup->normalizeScope('selected',[],[],[$aPage['recordIds'][1],$aPage['recordIds'][2]]));
    fnCheck($aResult['removed']===2 && $sKept===$sInfo.$sError.$sOther.$sBroken.$sHuge && $sRemoved===$sLarge.$sInfo,'correct physical records across block boundaries');
    [$aResult,$sKept,$sRemoved] = fnStage($sPath,$oCleanup->normalizeScope('filtered',[],['app'=>'hc_test','level'=>'1','since'=>strtotime('2026-12-19T00:00:00Z'),'until'=>strtotime('2026-12-20T00:00:00Z')],[]));
    fnCheck($aResult['removed']===2 && $sRemoved===$sInfo.$sInfo && $sKept===$sError.$sLarge.$sOther.$sBroken.$sHuge,'combined time application and severity');
    [$aResult,$sKept,$sRemoved] = fnStage($sPath,$oCleanup->normalizeScope('levels',[1],[],[]));
    fnCheck($aResult['removed']===4 && $aResult['skipped']===2 && $sKept===$sError.$sBroken.$sHuge && $sRemoved===$sInfo.$sLarge.$sInfo.$sOther,'selected levels preserve unreadable');
    [$aResult,$sKept,$sRemoved] = fnStage($sPath,$oCleanup->normalizeScope('all',[],[],[]));
    fnCheck($aResult['removed']===7 && $sKept==='' && $sRemoved===$sOriginal,'all includes unreadable');
    foreach ([['filtered',[],[],[]],['selected',[],[],[]],['levels',['1'],[],[]],['all',[1],[],[]],['selected',[],[],[$aPage['recordIds'][1],$aPage['recordIds'][1]]]] as $aInvalid) {
        try { $oCleanup->normalizeScope(...$aInvalid); fnCheck(false,'invalid scope accepted'); } catch (InvalidArgumentException $oError) {}
    }
    $sChanged = str_replace('hc_test','hc_yyyy',$sOriginal); file_put_contents($sPath,$sChanged);
    try { fnStage($sPath,$oCleanup->normalizeScope('selected',[],[],[$aPage['recordIds'][1]])); fnCheck(false,'stale record accepted'); } catch (RuntimeException $oError) { fnCheck($oError->getMessage()==='Log changed. Refresh the list.','stale rejected'); }
    file_put_contents($sPath,$sInfo.'{"level":');
    try { fnStage($sPath,$oCleanup->normalizeScope('all',[],[],[])); fnCheck(false,'incomplete tail accepted'); } catch (RuntimeException $oError) { fnCheck($oError->getMessage()==='Incomplete log record. Refresh and retry.','incomplete tail rejected'); }
    echo "PASS: cleanup staging, physical row IDs, filter intersection, malformed/oversize preservation, stale selection and incomplete tail rejection\n";
    file_put_contents($sPath,$sInfo.$sError); chmod($sPath,0640);
    if (!@link($sPath,$sDir.'/probe')) {
        try { $oCleanup->clean($sPath,'levels',[1],true); fnCheck(false,'unsupported hardlink accepted'); } catch (RuntimeException $oError) { fnCheck($oError->getMessage()==='Cannot retain recovery file.','hardlink unsupported fails closed'); }
        fnCheck(file_get_contents($sPath)===$sInfo.$sError,'original unchanged on hardlink failure');
        echo "PASS: unsupported hardlink fails without moving original; NOT_RUN: native publication tests\n";
    } else {
        unlink($sDir.'/probe');
        $hLateWriter = fopen($sPath,'ab');
        $aResult = $oCleanup->clean($sPath,'levels',[1],true);
        fnCheck($aResult['status']==='ok' && $aResult['removed']===1 && file_get_contents($sPath)===$sError && file_get_contents($sDir.'/'.$aResult['backup'])===$sInfo && file_get_contents($sDir.'/'.$aResult['recovery'])===$sInfo.$sError,'selective cleanup with recovery');
        fwrite($hLateWriter,$sOther); fclose($hLateWriter);
        fnCheck(file_get_contents($sDir.'/'.$aResult['recovery'])===$sInfo.$sError.$sOther && file_get_contents($sPath)===$sError,'late appended record retained in recovery');
        clearstatcache(true,$sPath);
        fnCheck((fileperms($sPath)&0777)===0640 && (fileperms(dirname($sDir.'/'.$aResult['recovery']))&0777)===0700,'mode preserved and recovery private');
        $aResult = $oCleanup->clean($sPath,'all',[],false);
        fnCheck($aResult['status']==='ok' && $aResult['removed']===1 && file_get_contents($sPath)==='' && $aResult['backup']===null,'full clean without separate backup');
        echo "PASS: native publication, permissions, late writer recovery, optional backup\n";
    }
} finally {
    foreach (glob($sDir.'/.hc-clean-*') as $sSub) { foreach (glob($sSub.'/*') as $sFile) unlink($sFile); rmdir($sSub); }
    foreach (glob($sDir.'/*') as $sFile) unlink($sFile);
    rmdir($sDir);
}
