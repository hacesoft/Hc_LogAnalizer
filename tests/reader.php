<?php
/** Regresní test čtení; předpony a pole, s text, n číslo, o objekt. 2026-12-18 / 1.0.0: první test.
 * 2026-12-18 / 1.0.2: vícenásobné úrovně, starší bloky a validace předvoleb.
 * 2026-12-18 / 1.0.3: počty a nadlimitní řádky.
 * 2026-12-18 / 1.0.5: přesné časové hranice a validace intervalů. 
 * 2026-12-18 / 1.0.6: počty podle filtrů a rozšířené časové předvolby.
 * 2026-12-21 / 1.0.20: validace formátu času a kompatibilita starších předvoleb.
 * 2026-12-21 / 1.0.22: strukturovaná vazba na aplikaci a společná závažnost. */
declare(strict_types=1);
require __DIR__ . '/../src/lib/Service/LogReader.php';
use OCA\HcHclogmanager\Service\LogReader;
require __DIR__ . '/../src/lib/Service/DisplaySettings.php';
use OCA\HcHclogmanager\Service\DisplaySettings;

// -------------------------------------------------------------------
/** Ověří tvrzení. @param bool $bOk Podmínka. @param string $sMessage Popis. @return void */
function fnCheck(bool $bOk,string $sMessage): void {
    if (!$bOk) throw new RuntimeException($sMessage);
}
$sPath = tempnam(sys_get_temp_dir(),'hc-log-');
try {
    $aLines = [];
    for ($nIndex=0;$nIndex<160;++$nIndex) {
        $aLines[] = json_encode(['level'=>$nIndex%5,'app'=>$nIndex%2?'hc_alpha':'beta','reqId'=>(string)$nIndex,
            'time'=>'2026-12-18T12:00:00+00:00','message'=>str_repeat('x',1000),'exception'=>['Trace'=>['test']]]);
    }
    file_put_contents($sPath,implode("\n",$aLines)."\n".'{"unfinished":');
    $oReader = new LogReader();
    $aSummary = $oReader->counts($sPath);
    fnCheck($aSummary['counts'] === [32,32,32,32,32] && $aSummary['skipped'] === 1 && $aSummary['next'] === '', 'all five counts and incomplete tail');
    fnCheck($oReader->counts($sPath,'',['app'=>'hc_alpha','level'=>'4','from'=>'2026-12-18'])['counts'] === [16,16,16,16,16], 'filtered counts ignore selected severity');
    fnCheck($oReader->counts($sPath,'',['from'=>'2026-12-17','to'=>'2026-12-17'])['counts'] === [0,0,0,0,0], 'empty date counts');
    $sCursor = '';
    $aActual = [];
    do {
        $aResult = $oReader->page($sPath,[],$sCursor);
        foreach ($aResult['rows'] as $aRow) $aActual[] = (int)$aRow['reqId'];
        $sCursor = $aResult['next'];
    } while ($sCursor !== '');
    fnCheck($aActual === range(159,0),'pages / chunk boundaries / partial tail');
    $aResult = $oReader->page($sPath,['app'=>'hc_alpha','level'=>'3','from'=>'2026-12-18','to'=>'2026-12-18']);
    fnCheck(count($aResult['rows']) === 16,'filter intersection');
    fnCheck($aResult['rows'][0]['exception']['Trace'][0] === 'test','complete trace');
    $aResult = $oReader->page($sPath,['levels'=>[3,4],'app'=>'hc_alpha']);
    fnCheck(count($aResult['rows']) === 32,'multi-level plus application');
    fnCheck(count($oReader->page($sPath,['levels'=>[3,4],'level'=>'0'])['rows']) === 0,'level intersection');
    try {
        $oReader->page($sPath,['levels'=>['3']]);
        fnCheck(false,'invalid levels accepted');
    } catch (InvalidArgumentException $oError) {}
    // Původní app zůstává beze změny, i když jde o chybu hostované aplikace.
    $aCases = [
        ['level'=>1,'app'=>'hc_example','reqId'=>'direct'],
        ['level'=>3,'app'=>'index','reqId'=>'trace','exception'=>['Trace'=>[['file'=>'/srv/nextcloud/custom_apps/hc_example/templates/main.php']]]],
        ['level'=>4,'app'=>'core','reqId'=>'previous','exception'=>['Previous'=>['File'=>'/srv/nextcloud/apps/hc_example/lib/Test.php']]],
        ['level'=>2,'app'=>'index','reqId'=>'url','url'=>'/nextcloud/index.php/apps/hc_example/api/list?x=1'],
        ['level'=>3,'app'=>'index','reqId'=>'message','message'=>'/srv/custom_apps/hc_example/test.php','url'=>'/apps/files/?q=/apps/hc_example/','exception'=>['Trace'=>[['file'=>'/srv/nextcloud/lib/base.php','args'=>['/srv/custom_apps/hc_example/test.php']]]]],
        ['level'=>4,'app'=>'webdav','reqId'=>'dav','url'=>'/remote.php/dav/files/demo/apps/hc_example/test.php'],
        ['level'=>3,'app'=>'hc_other','reqId'=>'other'],
        ['level'=>0,'app'=>'index','reqId'=>'file','exception'=>['file'=>'/srv/nextcloud/apps/hc_example/lib/Test.php']],
        ['level'=>3,'app'=>'index','reqId'=>'combined','url'=>'/apps/hc_other/list','exception'=>['Trace'=>[['file'=>'/srv/nextcloud/custom_apps/hc_example/lib/Test.php']]]],
    ];
    $aOriginalLines = array_map(fn($aRecord)=>json_encode($aRecord), $aCases);
    $sBefore = file_get_contents($sPath);
    file_put_contents($sPath,implode("\n",$aOriginalLines)."\n");
    $aPage = $oReader->page($sPath,['hc'=>true]);
    fnCheck(array_column($aPage['rows'],'reqId') === ['combined','file','other','url','previous','trace','direct'],'HC direct, trace, file, previous and route only');
    fnCheck($aPage['relatedApps'][0] === ['hc_other','hc_example'],'multiple related apps');
    fnCheck($aPage['rows'][5] === $aCases[1],'original trace and app preserved');
    $aPage = $oReader->page($sPath,['app'=>'hc_example','level'=>'errors','hc'=>true]);
    fnCheck(array_column($aPage['rows'],'reqId') === ['combined','previous','trace'],'group and specific related app intersection');
    fnCheck($oReader->counts($sPath,'',['app'=>'hc_example','level'=>'errors'])['counts'] === [1,1,1,2,1],'per-level counts with related app');
    fnCheck(array_column($oReader->page($sPath,['level'=>'errors'])['rows'],'reqId') === ['combined','other','dav','message','previous','trace'],'group across all apps');
    fnCheck(array_column($oReader->page($sPath,['app'=>'index','level'=>'errors'])['rows'],'reqId') === ['combined','message','trace'],'non-HC ID remains exact');
    fnCheck(file_get_contents($sPath) === implode("\n",$aOriginalLines)."\n",'read leaves raw file unchanged');
    file_put_contents($sPath,$sBefore);
    echo "PASS: related HaCeSOFT apps and combined error severity\n";
    $aSettings = DisplaySettings::DEFAULTS;
    $aSettings['levelsMask'] = 24;
    $aSettings['color3'] = '#AABBCC';
    fnCheck(DisplaySettings::validate($aSettings)['color3'] === '#aabbcc','valid color normalized');
    fnCheck(DisplaySettings::decode('invalid') === DisplaySettings::DEFAULTS,'invalid stored values fallback');
    $aLegacy = DisplaySettings::DEFAULTS;
    $aLegacy['color1'] = '#123456';
    unset($aLegacy['timeFormat'], $aLegacy['timeZone']);
    $aMigrated = DisplaySettings::decode(json_encode($aLegacy));
    fnCheck($aMigrated['color1'] === '#123456' && $aMigrated['timeFormat'] === 'DD.MM.YYYY HH:mm:ss' && $aMigrated['timeZone'] === 'local','legacy display preferences preserved');
    foreach (['ISO','HH:mm:ss','DD.MM.YYYY HH:mm:ss','YYYY-MM-DDTHH:mm:ss.SSS Z','YY/MM/DD (HH:mm)'] as $sMask) {
        $aTimeSettings = array_replace($aMigrated, ['timeFormat'=>$sMask,'timeZone'=>'utc']);
        fnCheck(DisplaySettings::validate($aTimeSettings) === $aTimeSettings,'valid time mask and zone');
    }
    foreach (['',' ','.-T','YYYY-MM-dd','<script>',"YYYY\n",true,str_repeat('YYYY',17)] as $oMask) {
        try {
            DisplaySettings::validate(array_replace($aMigrated,['timeFormat'=>$oMask]));
            fnCheck(false,'invalid time mask accepted');
        } catch (InvalidArgumentException $oError) {}
    }
    foreach (['Europe/Prague','other',null,true] as $oZone) {
        try {
            DisplaySettings::validate(array_replace($aMigrated,['timeZone'=>$oZone]));
            fnCheck(false,'invalid time zone accepted');
        } catch (InvalidArgumentException $oError) {}
    }
    echo "PASS: display time masks, zone validation and upgrade defaults\n";
    try {
        $aSettings['levelsMask'] = 0;
        DisplaySettings::validate($aSettings);
        fnCheck(false,'invalid mask accepted');
    } catch (InvalidArgumentException $oError) {}
    try {
        $aSettings['levelsMask'] = 31;
        $aSettings['color3'] = 'url(javascript:bad)';
        DisplaySettings::validate($aSettings);
        fnCheck(false,'invalid color accepted');
    } catch (InvalidArgumentException $oError) {}
    $aResult = $oReader->page($sPath,['query'=>'not found']);
    fnCheck($aResult['rows'] === [],'no matches');
    // Interval zahrnuje spodní hranici, horní nikoli; respektuje offset z logu.
    $nFrom = strtotime('2026-12-18T12:00:00Z');
    $nUntil = $nFrom + 3600;
    $aTimed = [
        ['level'=>3,'app'=>'hc_alpha','time'=>'2026-12-18T12:59:59+01:00','message'=>'before'],
        ['level'=>3,'app'=>'hc_alpha','time'=>'2026-12-18T13:00:00+01:00','message'=>'start'],
        ['level'=>3,'app'=>'hc_alpha','time'=>'2026-12-18T12:59:59Z','message'=>'inside'],
        ['level'=>3,'app'=>'hc_alpha','time'=>'2026-12-18T14:00:00+01:00','message'=>'end'],
        ['level'=>3,'app'=>'beta','time'=>'2026-12-18T12:30:00Z','message'=>'other app'],
        ['level'=>2,'app'=>'hc_alpha','time'=>'2026-12-18T12:30:00Z','message'=>'other level'],
    ];
    file_put_contents($sPath,implode("\n",array_map('json_encode',$aTimed))."\n");
    $aResult = $oReader->page($sPath,['since'=>$nFrom,'until'=>$nUntil,'app'=>'hc_alpha','level'=>'3']);
    fnCheck(array_column($aResult['rows'],'message') === ['inside','start'],'precise bounds, timezone offset and filter intersection');
    fnCheck(count($oReader->page($sPath,['since'=>null,'until'=>null])['rows']) === 6,'no time filter');
    foreach ([
        ['since'=>$nFrom],
        ['since'=>$nFrom,'until'=>$nFrom],
        ['since'=>(string)$nFrom,'until'=>$nUntil],
        ['since'=>-1,'until'=>$nUntil],
        ['since'=>$nFrom,'until'=>$nUntil,'from'=>'2026-12-18'],
    ] as $aInvalid) {
        try {
            $oReader->page($sPath,$aInvalid);
            fnCheck(false,'invalid precise time interval accepted');
        } catch (InvalidArgumentException $oError) {}
    }
    // Starý vzácný záznam až za osm MiB novějších neshod.
    $sRare = json_encode(['level'=>4,'app'=>'hc_alpha','message'=>'rare']);
    $sNoise = json_encode(['level'=>0,'app'=>'core','message'=>str_repeat('x',100000)]);
    file_put_contents($sPath, $sRare."\n".str_repeat($sNoise."\n",100));
    $aResult = $oReader->page($sPath,['levels'=>[4]]);
    fnCheck($aResult['rows'] === [] && $aResult['next'] !== '', 'rare result beyond first scan');
    $aResult = $oReader->page($sPath,['levels'=>[4]],$aResult['next']);
    fnCheck(count($aResult['rows']) === 1 && $aResult['rows'][0]['message'] === 'rare','rare result in older block');
    // Předvolby z 1.0.2 musí zůstat beze změny, pouze doplnit zobrazení počtů.
    $aLegacy = DisplaySettings::DEFAULTS;
    unset($aLegacy['showCounts']);
    $aLegacy['color4'] = '#123456';
    $aLegacy['levelsMask'] = 16;
    $aMigrated = DisplaySettings::decode(json_encode($aLegacy));
    fnCheck($aMigrated['showCounts'] === true && $aMigrated['color4'] === '#123456' && $aMigrated['levelsMask'] === 16, 'legacy preferences preserved');
    try {
        $aInvalid = DisplaySettings::DEFAULTS;
        $aInvalid['showCounts'] = 'false';
        DisplaySettings::validate($aInvalid);
        fnCheck(false,'invalid showCounts accepted');
    } catch (InvalidArgumentException $oError) {}
    // Řádka delší než celkový limit zpětného skenu: kritická před ní nesmí zmizet.
    $sHuge = '{"level":1,"message":"' . str_repeat('x', 20*1048576) . '"}';
    file_put_contents($sPath,$sRare."\n".$sHuge."\n".json_encode(['level'=>1,'message'=>'new'])."\n".'{"unfinished":');
    $sCursor = '';
    $aActual = [];
    $nSkipped = 0;
    $nPages = 0;
    do {
        $aResult = $oReader->page($sPath,['levels'=>[4]],$sCursor);
        foreach ($aResult['rows'] as $aRow) $aActual[] = $aRow['message'];
        $nSkipped += $aResult['skipped'];
        fnCheck(!$aResult['next'] || $aResult['next'] !== $sCursor,'oversize cursor progresses');
        $sCursor = $aResult['next'];
        fnCheck(++$nPages < 8,'oversize scan terminates');
    } while ($sCursor !== '');
    fnCheck($aActual === ['rare'] && $nSkipped === 2,'oversized line skipped; earlier fatal found');
    // Počty po více blocích, s fixní velikostí snímku i při přidání nového řádku.
    $sCursor = '';
    $aCounts = [0,0,0,0,0];
    $nSkipped = 0;
    $nPages = 0;
    do {
        $aResult = $oReader->counts($sPath,$sCursor);
        foreach ($aResult['counts'] as $nLevel => $nCount) $aCounts[$nLevel] += $nCount;
        $nSkipped += $aResult['skipped'];
        if ($nPages === 0) file_put_contents($sPath,"\n".$sRare."\n",FILE_APPEND);
        fnCheck(!$aResult['next'] || $aResult['next'] !== $sCursor,'count cursor progresses');
        $sCursor = $aResult['next'];
        fnCheck(++$nPages < 8,'count scan terminates');
    } while ($sCursor !== '');
    fnCheck($aCounts === [0,1,0,0,1] && $nSkipped === 2,'exact counts and skipped within snapshot');
    file_put_contents($sPath,$sHuge);
    $sCursor = '';
    $nSkipped = 0;
    $nPages = 0;
    do {
        $aResult = $oReader->page($sPath,['level'=>'4'],$sCursor);
        fnCheck($aResult['rows'] === [],'oversized incomplete tail never visible');
        $nSkipped += $aResult['skipped'];
        $sCursor = $aResult['next'];
        fnCheck(++$nPages < 8,'oversized tail terminates');
    } while ($sCursor !== '');
    fnCheck($nSkipped === 1,'oversized incomplete tail counted once');
    unset($sHuge);
    file_put_contents($sPath,implode("\n",array_slice($aLines,0,3))."\n");
    fnCheck(count($oReader->page($sPath)['rows'])===3,'small file');
    file_put_contents($sPath,'');
    fnCheck($oReader->page($sPath)['rows']===[],'empty file');
    fnCheck($oReader->counts($sPath)['counts'] === [0,0,0,0,0], 'all counts zero for empty log');
    echo "PASS: reader pagination, filters, precise time intervals, oversized records, snapshot counts, preferences, incomplete tail, trace, empty file\n";
} finally { unlink($sPath); }
