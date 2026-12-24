<?php
/** Regrese pouze čtecího přehledu. Předpony: a pole, b bool, m smíšený, n číslo, o objekt, s text.
 * 2026-12-23 / 1.2.1: simulovaný registr a oprávnění.
 */
declare(strict_types=1);

namespace OCP\App {
    class IAppManager {
        public function getEnabledApps(): array {return ['hc_hclogmanager'];}
        public function getAppInstalledVersions(bool $bOnlyEnabled=false): array {return ['hc_hclogmanager'=>'1.2.1','disabled_app'=>'1','removed'=>'1'];}
        public function getAppInfo(string $sId): ?array {return $sId==='removed'?null:['name'=>$sId==='disabled_app'?'Disabled app':'Hc LogManager'];}
        public function getAppNamespace(string $sId): string {return $sId==='disabled_app'?'OCA\\OddNamespace':'OCA\\HcHclogmanager';}
    }
}
namespace OCP\DB\QueryBuilder {
    class IQueryBuilder {
        public const PARAM_INT=1;
        private array $aConditions=[],$aColumns=[],$aOrder=[];
        private int $nStart=0,$nLimit=100;
        private bool $bCount=false;
        /** Testovací builder umožňuje jen SELECT. */
        public function __construct(private \OCP\IDBConnection $oDb) {}
        public function selectAlias($mExpression,$sAlias) {$this->bCount=true;return $this;}
        public function select(...$aCols) {$this->aColumns=$aCols;return $this;}
        public function from($sTable) {if ($sTable!=='jobs') throw new \LogicException('unexpected table');return $this;}
        public function func() {return $this;}
        public function count($sCol) {return 'COUNT';}
        public function expr() {return $this;}
        public function createNamedParameter($mValue,$nType=2) {return $mValue;}
        public function eq($sColumn,$mValue) {return fn($aRow)=>(string)$aRow[$sColumn]===(string)$mValue;}
        public function gt($sColumn,$mValue) {return fn($aRow)=>$aRow[$sColumn]>$mValue;}
        public function iLike($sColumn,$sPattern) {
            $sRegex='';
            for ($nI=0;$nI<strlen($sPattern);++$nI) {
                $sChar=$sPattern[$nI];
                if ($sChar==='\\') $sRegex.=preg_quote($sPattern[++$nI],'~');
                elseif ($sChar==='%') $sRegex.='.*';
                elseif ($sChar==='_') $sRegex.='.';
                else $sRegex.=preg_quote($sChar,'~');
            }
            return fn($aRow)=>preg_match('~^'.$sRegex.'$~iD',$aRow[$sColumn])===1;
        }
        public function orX(...$aPredicates) {return fn($aRow)=>in_array(true,array_map(fn($fnPredicate)=>$fnPredicate($aRow),$aPredicates),true);}
        public function andWhere($fnPredicate) {$this->aConditions[]=$fnPredicate;return $this;}
        public function orderBy($sCol,$sDirection) {$this->aOrder=[[$sCol,$sDirection]];return $this;}
        public function addOrderBy($sCol,$sDirection) {$this->aOrder[]=[$sCol,$sDirection];return $this;}
        public function setFirstResult($nStart) {$this->nStart=$nStart;return $this;}
        public function setMaxResults($nLimit) {$this->nLimit=$nLimit;return $this;}
        /** Simuluje SELECT, řazení, stránkování a projekci. */
        public function executeQuery() {
            if ($this->oDb->bFail) throw new \RuntimeException('private failure');
            ++$this->oDb->nReads;
            $aRows=$this->oDb->aRows;
            foreach ($this->aConditions as $fnPredicate) $aRows=array_filter($aRows,$fnPredicate);
            if ($this->bCount) return new \OCP\Result([['total'=>count($aRows)]]);
            if (in_array('argument',$this->aColumns,true) || in_array('*',$this->aColumns,true)) throw new \LogicException('arguments selected');
            usort($aRows,function($aFirst,$aSecond) {
                foreach ($this->aOrder as [$sCol,$sDir]) {
                    $nCmp=$aFirst[$sCol]<=>$aSecond[$sCol];if($nCmp) return $sDir==='DESC'?-$nCmp:$nCmp;
                }
                return 0;
            });
            return new \OCP\Result(array_map(fn($aRow)=>array_intersect_key($aRow,array_flip($this->aColumns)),array_slice($aRows,$this->nStart,$this->nLimit)));
        }
    }
}
namespace OCP {
    class Result {
        public function __construct(private array $aRows) {}
        public function fetchAssociative() {return array_shift($this->aRows)??false;}
        public function closeCursor(): void {}
    }
    class IDBConnection {
        public int $nReads=0;public bool $bFail=false;
        public function __construct(public array $aRows) {}
        public function getQueryBuilder() {return new \OCP\DB\QueryBuilder\IQueryBuilder($this);}
        public function escapeLikeParameter($sValue) {return addcslashes($sValue,'\\%_');}
    }
    class IConfig {
        public function getAppValue($sApp,$sKey,$sDefault='') {return $sKey==='backgroundjobs_mode'?'cron':($sKey==='lastcron'?'1798038000':$sDefault);}
    }
    class IRequest {}
    class User {
        public function __construct(private string $sId,private bool $bEnabled=true) {}
        public function getUID(): string {return $this->sId;}
        public function isEnabled(): bool {return $this->bEnabled;}
    }
    class IUserSession {
        public function __construct(public ?User $oUser) {}
        public function getUser(): ?User {return $this->oUser;}
    }
    class IGroupManager {
        public function isAdmin($sId) {return $sId==='admin';}
    }
}
namespace OCP\AppFramework {
    class Controller {public function __construct($sApp,$oRequest) {}}
}
namespace OCP\AppFramework\Http {
    class DataResponse {
        public array $aHeaders=[];
        public function __construct(public array $aData,public int $nStatus=200) {}
        public function addHeader($sName,$sValue) {$this->aHeaders[$sName]=$sValue;}
    }
}
namespace OCA\HcHclogmanager\AppInfo {
    class Application {const APP_ID='hc_hclogmanager';}
}
namespace {
    use OCA\HcHclogmanager\Service\BackgroundJobOverview;
    use OCA\HcHclogmanager\Controller\BackgroundJobsController;
    require __DIR__.'/../src/lib/Service/BackgroundJobOverview.php';
    require __DIR__.'/../src/lib/Controller/BackgroundJobsController.php';

    // -------------------------------------------------------------------
    /** Skutečný test i s vypnutými PHP assertions. @param bool $bCondition Výsledek. @param string $sLabel Test. */
    function fnCheck(bool $bCondition,string $sLabel): void {if (!$bCondition) throw new \RuntimeException($sLabel);}

    // -------------------------------------------------------------------
    /** Testovací registrovaný řádek, včetně argumentu který nesmí být čten. */
    function fnJob(string $sId,string $sClass,int $nRun=0,int $nReserved=0): array {
        return ['id'=>$sId,'class'=>$sClass,'last_run'=>$nRun,'last_checked'=>1798039000,'reserved_at'=>$nReserved,'execution_duration'=>12,'argument'=>'synthetic confidential argument'];
    }

    $sBig='113274702148952060';
    $aRows=[fnJob($sBig,'OCA\\LogCleaner\\Cron\\Cleanup'),
        fnJob('2','OCA\\HcHclogmanager\\BackgroundJob\\ForwardLogs',1798037000),
        fnJob('3','OCA\\OddNamespace\\Task',1798036000,1798039000),
        fnJob('4','OC\\BackgroundJob\\Cleanup',1798035000),
        fnJob('5','OCA\\HcHclogmanagerOther\\Task',0)];
    for ($nId=10;$nId<120;++$nId) $aRows[]=fnJob((string)$nId,'OCA\\HcHclogmanager\\BackgroundJob\\Test'.$nId,1798035000+$nId);
    $oDb=new \OCP\IDBConnection($aRows);$oService=new BackgroundJobOverview($oDb,new \OCP\App\IAppManager(),new \OCP\IConfig());
    $aPage=$oService->page('','','','id','ASC',0);
    $aNext=$oService->page('','','','id','ASC',1);
    fnCheck($aPage['total']===115 && count($aPage['rows'])===100 && count($aNext['rows'])===15,'bounded pagination');
    fnCheck($aNext['rows'][14]['id']===$sBig,'exact big string ID');
    fnCheck(count(array_unique(array_column(array_merge($aPage['rows'],$aNext['rows']),'id')))===115,'all rows discoverable');
    fnCheck($aPage['rows'][0]['app']==='hc_hclogmanager' && $aPage['rows'][0]['ownerState']==='enabled','namespace owner');
    fnCheck($aPage['rows'][1]['app']==='disabled_app' && $aPage['rows'][1]['ownerState']==='disabled','disabled namespace owner');
    fnCheck($aPage['rows'][2]['ownerState']==='core' && $aPage['rows'][3]['ownerState']==='unknown','core and namespace boundary');
    fnCheck($aNext['rows'][14]['ownerState']==='unknown','missing app registration retained');
    fnCheck($oService->page($sBig,'','','class','ASC',0)['rows'][0]['id']===$sBig,'exact search BIGINT');
    fnCheck($oService->page('logcleaner','','','class','ASC',0)['total']===1,'case insensitive class search');
    fnCheck($oService->page('%','','','class','ASC',0)['total']===0,'escape wildcard');
    fnCheck($oService->page('','disabled_app','reserved','lastRun','DESC',0)['total']===1,'app and state intersection');
    fnCheck($oService->page('','core','','class','ASC',0)['total']===1,'core filter');
    fnCheck($oService->page('','','never','class','ASC',0)['total']===2,'unstarted registrations');
    fnCheck($oService->page('','','started','lastRun','DESC',0)['rows'][0]['id']==='2','timestamp sorting');
    fnCheck($aPage['mode']==='cron' && $aPage['lastCron']===1798038000,'scheduler metadata');
    fnCheck(!str_contains(json_encode($aPage),'confidential argument'),'no job arguments');
    $oSession=new \OCP\IUserSession(new \OCP\User('ordinary'));
    $oController=new BackgroundJobsController(new \OCP\IRequest(),$oSession,new \OCP\IGroupManager(),$oService);
    $nReads=$oDb->nReads;
    fnCheck($oController->overview()->nStatus===403 && $oDb->nReads===$nReads,'ordinary account denied before query');
    $oSession->oUser=new \OCP\User('admin',false);
    fnCheck($oController->overview()->nStatus===403,'disabled administrator denied');
    $oSession->oUser=new \OCP\User('admin');
    fnCheck($oController->overview(sort:'id; DROP')->nStatus===400 && $oController->overview(direction:'bad')->nStatus===400,'sort whitelist');
    fnCheck($oController->overview(app:'unknown')->nStatus===400 && $oController->overview(page:-1)->nStatus===400,'filter validation');
    fnCheck($oController->overview()->aHeaders['Cache-Control']==='no-store, private','private response');
    $oDb->bFail=true;$oError=$oController->overview();
    fnCheck($oError->nStatus===409 && $oError->aData['error']==='Background jobs unavailable.','safe DB error');
    fnCheck($oDb->aRows===$aRows,'registry unchanged');
    echo "PASS: background jobs read-only overview, owner metadata, unknown/disabled/core jobs, exact bigint IDs, filters, paging, admin and privacy\n";
}
