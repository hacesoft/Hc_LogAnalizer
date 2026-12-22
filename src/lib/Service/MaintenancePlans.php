<?php
/**
 * Globální plány údržby a jednorázová rezervace termínu před I/O.
 * Předpony: o objekt, a pole, s text, n číslo, b bool, fn funkce.
 * 2026-12-21 / 1.0.23: administrace, postupný cron a audit posledního běhu.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Service;

use OCP\IDBConnection;
use OCP\DB\QueryBuilder\IQueryBuilder;

final class MaintenancePlans {
    private const TABLE = 'hc_hclog_maintenance';
    private const LIMIT = 20;

    // -------------------------------------------------------------------
    /**
     * Používá společný zámek historie a údržby, aby se nesouběžilo s ručním čištěním.
     * @param IDBConnection $oDb Databáze Nextcloudu.
     * @param Statistics $oStats Historie a společný zámek.
     * @param CleanupPolicy $oPolicy Globální retence záloh.
     */
    public function __construct(private IDBConnection $oDb, private Statistics $oStats, private CleanupPolicy $oPolicy) {}


    // -------------------------------------------------------------------
    /**
     * Načte jediný dokument přímo z DB, nikoli z cache nastavení.
     * @return array Stav a informace, zda DB řádek existuje.
     */
    private function load(): array {
        $oQ = $this->oDb->getQueryBuilder();
        $oR = $oQ->select('payload')->from(self::TABLE)->where($oQ->expr()->eq('id',$oQ->createNamedParameter(1,IQueryBuilder::PARAM_INT)))->executeQuery();
        try { $aRow = $oR->fetchAssociative(); }
        finally { $oR->closeCursor(); }
        if (!$aRow) return ['exists'=>false,'plans'=>[]];
        $aPlans = json_decode($aRow['payload'],true,16,JSON_THROW_ON_ERROR);
        if (!is_array($aPlans) || !array_is_list($aPlans) || count($aPlans) > self::LIMIT) throw new \RuntimeException('Maintenance unavailable.');
        $aSeen = [];
        foreach ($aPlans as $aPlan) {
            if (!is_array($aPlan) || !is_string($aPlan['id'] ?? null) || !preg_match('/^[a-f0-9]{24}$/D',$aPlan['id']) ||
                isset($aSeen[$aPlan['id']]) || !is_int($aPlan['revision'] ?? null) || $aPlan['revision'] < 1 ||
                !is_int($aPlan['next'] ?? null) || $aPlan['next'] < 0 || !is_array($aPlan['values'] ?? null) ||
                !array_key_exists('last',$aPlan) || ($aPlan['last'] !== null && (!is_array($aPlan['last']) ||
                !in_array($aPlan['last']['status'] ?? null,['running','ok','failed','interrupted'],true)))) {
                throw new \RuntimeException('Maintenance unavailable.');
            }
            MaintenanceSchedule::validate($aPlan['values']);
            if ($aPlan['values']['enabled'] !== ($aPlan['next'] > 0)) throw new \RuntimeException('Maintenance unavailable.');
            $aSeen[$aPlan['id']] = true;
        }
        return ['exists'=>true,'plans'=>$aPlans];
    }


    // -------------------------------------------------------------------
    /**
     * Uloží stav atomickým SQL příkazem; před provedením údržby musí uspět.
     * @param array $aState Stav pod společným zámkem.
     * @return void
     */
    private function persist(array &$aState): void {
        $oQ = $this->oDb->getQueryBuilder();
        $sPayload = json_encode($aState['plans'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        if ($aState['exists']) {
            $nChanged = $oQ->update(self::TABLE)->set('payload',$oQ->createNamedParameter($sPayload))->where($oQ->expr()->eq('id',$oQ->createNamedParameter(1,IQueryBuilder::PARAM_INT)))->executeStatement();
            if ($nChanged !== 1) throw new \RuntimeException('Maintenance unavailable.');
        } else {
            $nChanged = $oQ->insert(self::TABLE)->values(['id'=>$oQ->createNamedParameter(1,IQueryBuilder::PARAM_INT),'payload'=>$oQ->createNamedParameter($sPayload)])->executeStatement();
            if ($nChanged !== 1) throw new \RuntimeException('Maintenance unavailable.');
            $aState['exists'] = true;
        }
    }


    // -------------------------------------------------------------------
    /**
     * Vrátí aktuální seznam; nevykonává údržbu.
     * @return array Plány a maximální počet.
     */
    public function get(): array {
        return ['plans'=>$this->load()['plans'],'limit'=>self::LIMIT];
    }


    // -------------------------------------------------------------------
    /**
     * Najde záznam s očekávanou revizí, aby prohlížeč nepřepsal cizí změnu.
     * @param array $aPlans Seznam.
     * @param string $sId ID.
     * @param int $nRevision Očekávaná revize.
     * @return int Index záznamu.
     */
    private function index(array $aPlans, string $sId, int $nRevision): int {
        foreach ($aPlans as $nIndex => $aPlan) {
            if ($aPlan['id'] === $sId && $aPlan['revision'] === $nRevision) return $nIndex;
        }
        throw new \RuntimeException('Maintenance plans changed. Refresh.');
    }


    // -------------------------------------------------------------------
    /**
     * Vytvoří nebo upraví plán; aktivní destruktivní akce vyžaduje potvrzení.
     * @param string $sId Prázdné ID pro nový plán.
     * @param int $nRevision Revize nebo nula.
     * @param array $aValues Konfigurace.
     * @param bool $bConfirmed Výslovný souhlas s automatickým mazáním.
     * @param int $nNow Čas serveru.
     * @return array Aktualizovaný seznam.
     */
    public function save(string $sId, int $nRevision, array $aValues, bool $bConfirmed, int $nNow): array {
        $aValues = MaintenanceSchedule::validate($aValues);
        if ($aValues['enabled'] && $aValues['action'] !== 'backup' && !$bConfirmed) throw new \InvalidArgumentException('Invalid maintenance plan.');
        return $this->oStats->locked(function() use ($sId,$nRevision,$aValues,$nNow): array {
            $aState = $this->load();
            if ($sId === '') {
                if ($nRevision !== 0 || count($aState['plans']) >= self::LIMIT) throw new \InvalidArgumentException('Invalid maintenance plan.');
                $nIndex = count($aState['plans']);
                $aPlan = ['id'=>bin2hex(random_bytes(12)),'revision'=>0,'last'=>null];
            } else {
                $nIndex = $this->index($aState['plans'],$sId,$nRevision);
                $aPlan = $aState['plans'][$nIndex];
                // Uložený nedokončený běh nikdy nenavazujeme; explicitní editace plán znovu naplánuje.
                if (($aPlan['last']['status'] ?? '') === 'running') {
                    $aPlan['last']['status'] = 'interrupted';
                    $aPlan['last']['finished'] = $nNow;
                    $aPlan['last']['error'] = 'Maintenance run needs review.';
                }
            }
            ++$aPlan['revision'];
            $aPlan['values'] = $aValues;
            $aPlan['next'] = MaintenanceSchedule::next($aValues,$nNow);
            $aState['plans'][$nIndex] = $aPlan;
            $this->persist($aState);
            return ['plans'=>$aState['plans'],'limit'=>self::LIMIT];
        });
    }


    // -------------------------------------------------------------------
    /**
     * Odstraní jen konfiguraci, nikdy log ani zálohy.
     * @param string $sId ID plánu.
     * @param int $nRevision Očekávaná revize.
     * @return array Aktualizovaný seznam.
     */
    public function remove(string $sId, int $nRevision): array {
        return $this->oStats->locked(function() use ($sId,$nRevision): array {
            $aState = $this->load();
            $nIndex = $this->index($aState['plans'],$sId,$nRevision);
            array_splice($aState['plans'],$nIndex,1);
            $this->persist($aState);
            return ['plans'=>$aState['plans'],'limit'=>self::LIMIT];
        });
    }


    // -------------------------------------------------------------------
    /**
     * Provede maximálně jeden splatný plán. Rezervace je trvalá ještě před manipulací s logem.
     * Po přerušeném či neúspěšném běhu se plán pozastaví; neprovádí slepý opakovaný pokus.
     * @param int $nNow Čas serveru.
     * @return void
     */
    public function run(int $nNow): void {
        $this->oStats->locked(function() use ($nNow): void {
            $aState = $this->load();
            $bChanged = false;
            foreach ($aState['plans'] as &$aPlan) {
                if (($aPlan['last']['status'] ?? '') === 'running') {
                    $aPlan['last']['status'] = 'interrupted';
                    $aPlan['last']['finished'] = $nNow;
                    $aPlan['last']['error'] = 'Maintenance run needs review.';
                    $aPlan['values']['enabled'] = false;
                    $aPlan['next'] = 0;
                    ++$aPlan['revision'];
                    $bChanged = true;
                }
            }
            unset($aPlan);
            if ($bChanged) $this->persist($aState);
            $aDue = array_filter($aState['plans'],fn(array $aPlan): bool => $aPlan['values']['enabled'] && $aPlan['next'] > 0 && $aPlan['next'] <= $nNow);
            $aPriority = ['backup'=>0,'backup_delete'=>1,'delete'=>2];
            uasort($aDue,fn(array $aLeft,array $aRight): int => ($aLeft['next'] <=> $aRight['next']) ?: ($aPriority[$aLeft['values']['action']] <=> $aPriority[$aRight['values']['action']]) ?: strcmp($aLeft['id'],$aRight['id']));
            $nIndex = array_key_first($aDue);
            if ($nIndex === null) return;
            $aPlan = &$aState['plans'][$nIndex];
            $aLast = ['scheduled'=>$aPlan['next'],'started'=>$nNow,'finished'=>0,'status'=>'running','matched'=>null,'removed'=>null,'skipped'=>null,'backup'=>null,'recovery'=>null,'warning'=>false,'error'=>''];
            $aPlan['last'] = $aLast;
            $aPlan['next'] = MaintenanceSchedule::next($aPlan['values'],$nNow);
            ++$aPlan['revision'];
            $this->persist($aState);
            try {
                $aLast = array_replace($aLast,$this->execute($aPlan['values']));
            } catch (\Throwable $oError) {
                $aLast['status'] = 'failed';
                $aSafe = ['Log file is unavailable.','File logging is required.','Log changed. Refresh the list.','Log exceeds live cleanup limit (64 MiB).','Incomplete log record. Refresh and retry.','Cleanup already running.','Cannot open backup.','Cannot flush cleanup files.','Cannot write cleanup file.','Statistics collection incomplete.','Cannot retain recovery file.'];
                $aLast['error'] = in_array($oError->getMessage(),$aSafe,true) ? $oError->getMessage() : 'Maintenance run needs review.';
            }
            $aLast['finished'] = max($nNow,time());
            $aPlan['last'] = $aLast;
            if ($aLast['status'] !== 'ok' || $aLast['warning']) {
                $aPlan['values']['enabled'] = false;
                $aPlan['next'] = 0;
            }
            ++$aPlan['revision'];
            $this->persist($aState);
        });
    }


    // -------------------------------------------------------------------
    /**
     * Použije totožný selektivní postup jako ruční údržba, včetně zachování historie.
     * @param array $aValues Ověřený plán.
     * @return array Výsledek bez obsahu logu.
     */
    private function execute(array $aValues): array {
        $sPath = $this->oStats->path();
        $oCleanup = new LogCleanup();
        if ($aValues['action'] === 'backup') {
            $aResult = $oCleanup->backup($sPath,$aValues['levels']);
        } else {
            $aResult = $oCleanup->clean($sPath,'levels',$aValues['levels'],$aValues['action']==='backup_delete',[],[],
                fn($hIn,$aBefore,$hOut,$aTarget,$sRecovery) => $this->oStats->prepareReplacement($sPath,$hIn,$aBefore,$hOut,$aTarget,$sRecovery));
            $aResult['matched'] = $aResult['status']==='ok' ? $aResult['removed'] : null;
        }
        $bWarning = $aResult['retentionWarning'] ?? false;
        if ($aResult['status']==='ok') {
            try {
                if ($aResult['removed'] > 0) $this->oStats->collect($sPath);
                if ($aResult['backup'] !== null || $aResult['removed'] > 0) {
                    $aRetention = $this->oPolicy->maintain($sPath);
                    $bWarning = $bWarning || $aRetention['retentionWarning'];
                }
            } catch (\Throwable) { $bWarning = true; }
        }
        return ['status'=>$aResult['status'],'matched'=>$aResult['matched'],'removed'=>$aResult['removed'],'skipped'=>$aResult['skipped'],
            'backup'=>$aResult['backup'],'recovery'=>$aResult['recovery'],'warning'=>$bWarning,
            'error'=>$aResult['status']==='interrupted' || $bWarning ? 'Maintenance run needs review.' : ''];
    }
}
