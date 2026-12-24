<?php
/**
 * Pouze čtecí diagnostika registru úloh Nextcloud 35; nevytváří instance úloh.
 * Předpony: a pole, b bool, n číslo, o objekt, s text.
 * 2026-12-23 / 1.2.1: první verze.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Service;

use OCP\App\IAppManager;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;
use OCP\IConfig;

final class BackgroundJobOverview {
    private const PAGE_SIZE = 100;
    private const SORTS = ['id'=>'id','class'=>'class','lastRun'=>'last_run','reserved'=>'reserved_at','duration'=>'execution_duration'];

    // -------------------------------------------------------------------
    /** @param IDBConnection $oDb Databáze serveru. @param IAppManager $oApps Katalog aplikací. @param IConfig $oConfig Konfigurace serveru. */
    public function __construct(private IDBConnection $oDb,private IAppManager $oApps,private IConfig $oConfig) {}


    // -------------------------------------------------------------------
    /**
     * Načte metadata nainstalovaných včetně vypnutých aplikací. Úlohy se nenačítají.
     * @return array Katalog pro identifikaci jmenných prostorů a filtr.
     */
    private function catalog(): array {
        $aEnabled=array_fill_keys($this->oApps->getEnabledApps(),true);
        $aCatalog=[];
        foreach ($this->oApps->getAppInstalledVersions(false) as $sId=>$sVersion) {
            if ($sId==='core' || !is_string($sId) || !preg_match('/^[a-zA-Z0-9_-]+$/D',$sId)) continue;
            try {
                $aInfo=$this->oApps->getAppInfo($sId);
                if (!$aInfo) continue;
                $sNamespace=trim($this->oApps->getAppNamespace($sId),'\\');
                if (!str_starts_with($sNamespace,'OCA\\')) continue;
                $sName=is_string($aInfo['name']??null)?$aInfo['name']:$sId;
                $aCatalog[$sId]=['id'=>$sId,'name'=>$sName,'namespace'=>$sNamespace,'enabled'=>isset($aEnabled[$sId])];
            } catch (\Throwable) {
                // Metadata odstraněné/poškozené aplikace nejsou důvodem skrýt registrovanou úlohu.
            }
        }
        ksort($aCatalog,SORT_NATURAL|SORT_FLAG_CASE);
        return $aCatalog;
    }


    // -------------------------------------------------------------------
    /**
     * Přiřadí vlastníka podle ověřených metadat namespace. Neověřený případ zůstane neurčený.
     * @param string $sClass Registrovaná třída. @param array $aCatalog Katalog aplikací.
     * @return array Vlastník a jeho stav.
     */
    private function owner(string $sClass,array $aCatalog): array {
        if (str_starts_with(strtolower($sClass),'oc\\') || str_starts_with(strtolower($sClass),'ocp\\')) {
            return ['app'=>'core','appName'=>'Nextcloud','ownerState'=>'core'];
        }
        $aMatches=[];
        $nLongest=0;
        foreach ($aCatalog as $aApp) {
            $sPrefix=$aApp['namespace'].'\\';
            if (strncasecmp($sClass,$sPrefix,strlen($sPrefix))!==0) continue;
            $nLength=strlen($sPrefix);
            if ($nLength>$nLongest) {$aMatches=[];$nLongest=$nLength;}
            if ($nLength===$nLongest) $aMatches[]=$aApp;
        }
        if (count($aMatches)!==1) return ['app'=>'','appName'=>'','ownerState'=>'unknown'];
        $aApp=$aMatches[0];
        return ['app'=>$aApp['id'],'appName'=>$aApp['name'],'ownerState'=>$aApp['enabled']?'enabled':'disabled'];
    }


    // -------------------------------------------------------------------
    /**
     * Připojí výhradně parametrizované filtry pro obě čtecí SQL operace.
     * @param IQueryBuilder $oQ Builder. @param string $sSearch Hledání. @param string $sApp ID.
     * @param string $sStatus Stav záznamu. @param array $aCatalog Katalog.
     * @return void
     */
    private function filters(IQueryBuilder $oQ,string $sSearch,string $sApp,string $sStatus,array $aCatalog): void {
        if ($sSearch!=='') {
            if (preg_match('/^[0-9]{1,19}$/D',$sSearch)) {
                if (strlen($sSearch)===19 && strcmp($sSearch,'9223372036854775807')>0) throw new \InvalidArgumentException('Invalid filter.');
                // BIGINT ID zůstává řetězcem, i na 32bitovém PHP a v JavaScriptu.
                $oQ->andWhere($oQ->expr()->eq('id',$oQ->createNamedParameter($sSearch)));
            } else {
                $oQ->andWhere($oQ->expr()->iLike('class',$oQ->createNamedParameter('%'.$this->oDb->escapeLikeParameter($sSearch).'%')));
            }
        }
        if ($sApp==='core') {
            $oQ->andWhere($oQ->expr()->orX(
                $oQ->expr()->iLike('class',$oQ->createNamedParameter($this->oDb->escapeLikeParameter('OC\\').'%')),
                $oQ->expr()->iLike('class',$oQ->createNamedParameter($this->oDb->escapeLikeParameter('OCP\\').'%'))
            ));
        } elseif ($sApp!=='') {
            if (!isset($aCatalog[$sApp])) throw new \InvalidArgumentException('Invalid filter.');
            $oQ->andWhere($oQ->expr()->iLike('class',$oQ->createNamedParameter($this->oDb->escapeLikeParameter($aCatalog[$sApp]['namespace'].'\\').'%')));
        }
        if ($sStatus==='never') $oQ->andWhere($oQ->expr()->eq('last_run',$oQ->createNamedParameter(0,IQueryBuilder::PARAM_INT)));
        elseif ($sStatus==='reserved') $oQ->andWhere($oQ->expr()->gt('reserved_at',$oQ->createNamedParameter(0,IQueryBuilder::PARAM_INT)));
        elseif ($sStatus==='started') $oQ->andWhere($oQ->expr()->gt('last_run',$oQ->createNamedParameter(0,IQueryBuilder::PARAM_INT)));
    }


    // -------------------------------------------------------------------
    /**
     * Vrátí omezenou stránku všech registrovaných úloh včetně nefunkčních tříd.
     * Argumenty úloh (mohou obsahovat tajemství) se z DB vůbec nečtou.
     * @param string $sSearch Třída nebo přesné ID.
     * @param string $sApp Aplikace.
     * @param string $sStatus Filtr registru.
     * @param string $sSort Sloupec.
     * @param string $sDirection Směr.
     * @param int $nPage Stránka od nuly.
     * @return array Přehled pro správce.
     */
    public function page(string $sSearch,string $sApp,string $sStatus,string $sSort,string $sDirection,int $nPage): array {
        $sSearch=trim($sSearch);
        if (strlen($sSearch)>256 || strlen($sApp)>128 || !in_array($sStatus,['','never','reserved','started'],true)
            || !isset(self::SORTS[$sSort]) || !in_array($sDirection,['ASC','DESC'],true) || $nPage<0 || $nPage>10000000) {
            throw new \InvalidArgumentException('Invalid filter.');
        }
        $aCatalog=$this->catalog();
        $oQ=$this->oDb->getQueryBuilder();
        $oQ->selectAlias($oQ->func()->count('*'),'total')->from('jobs');
        $this->filters($oQ,$sSearch,$sApp,$sStatus,$aCatalog);
        $oResult=$oQ->executeQuery();
        try {$nTotal=max(0,(int)($oResult->fetchAssociative()['total']??0));} finally {$oResult->closeCursor();}
        $nPage=min($nPage,max(0,intdiv(max(0,$nTotal-1),self::PAGE_SIZE)));
        $oQ=$this->oDb->getQueryBuilder();
        $oQ->select('id','class','last_run','last_checked','reserved_at','execution_duration')->from('jobs');
        $this->filters($oQ,$sSearch,$sApp,$sStatus,$aCatalog);
        $oQ->orderBy(self::SORTS[$sSort],$sDirection);
        if ($sSort!=='id') $oQ->addOrderBy('id','ASC');
        $oQ->setFirstResult($nPage*self::PAGE_SIZE)->setMaxResults(self::PAGE_SIZE);
        $aRows=[];$oResult=$oQ->executeQuery();
        try {
            while ($aRow=$oResult->fetchAssociative()) {
                $sClass=(string)$aRow['class'];
                $aRows[]=['id'=>(string)$aRow['id'],'class'=>$sClass,'lastRun'=>max(0,(int)$aRow['last_run']),
                    'lastChecked'=>max(0,(int)$aRow['last_checked']),'reservedAt'=>max(0,(int)$aRow['reserved_at']),
                    'duration'=>max(0,(int)$aRow['execution_duration'])]+$this->owner($sClass,$aCatalog);
            }
        } finally {$oResult->closeCursor();}
        $aApps=[['id'=>'core','name'=>'Nextcloud']];
        foreach ($aCatalog as $aApp) $aApps[]=['id'=>$aApp['id'],'name'=>$aApp['name']];
        $sMode=$this->oConfig->getAppValue('core','backgroundjobs_mode','');
        return ['rows'=>$aRows,'apps'=>$aApps,'total'=>$nTotal,'page'=>$nPage,'pageSize'=>self::PAGE_SIZE,
            'mode'=>in_array($sMode,['cron','ajax','webcron'],true)?$sMode:'',
            'lastCron'=>max(0,(int)$this->oConfig->getAppValue('core','lastcron','0')),'updated'=>time()];
    }
}
