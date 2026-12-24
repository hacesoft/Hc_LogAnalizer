<?php
/**
 * Globální profil a omezené doručování externích záznamů.
 * Předpony: a pole, s text, n číslo, b bool, o objekt.
 * 2026-12-23 / 1.2.0: první verze.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Service;

final class ExternalLogForwarder {
    // -------------------------------------------------------------------
    /** @param Statistics $oStats Společný zámek a kurzor. @param ExternalLogQueue $oQueue Fronta. @param ExternalLogTransport $oTransport Přenos. */
    public function __construct(private Statistics $oStats,private ExternalLogQueue $oQueue,private ExternalLogTransport $oTransport) {}


    // -------------------------------------------------------------------
    /** Vrací pouze konfiguraci a agregovaný stav, nikdy tajemství ani logy. @return array Stav. */
    public function get(): array {
        $aProfile=$this->oQueue->profile();$aMeta=$this->oQueue->meta();unset($aMeta['next']);
        return ['settings'=>$aProfile['settings'],'hasSecret'=>$aProfile['secret']!=='','status'=>$aMeta];
    }


    // -------------------------------------------------------------------
    /** Uloží globální nastavení po souhlasu. @param array $aValues Nastavení. @param string $sSecret Nová hlavička. @param bool $bRemove Odstranění. @param bool $bConfirmed Souhlas. @param bool $bMovePending Výslovný souhlas se změnou cíle čekajících záznamů. @return array Stav. */
    public function save(array $aValues,string $sSecret,bool $bRemove,bool $bConfirmed,bool $bMovePending=false): array {
        return $this->oStats->locked(function() use ($aValues,$sSecret,$bRemove,$bConfirmed,$bMovePending): array {
            $aNew=ForwardSettings::validate($aValues);$aOld=$this->oQueue->profile();
            $bChanged=ForwardSettings::target($aNew)!==ForwardSettings::target($aOld['settings']);
            if ($aNew['enabled'] && !$bConfirmed) throw new \RuntimeException('Confirm forwarding detailed logs.');
            if ($aOld['settings']['enabled'] && $bChanged) throw new \RuntimeException('Disable external logging before changing destination.');
            if ($bChanged && $this->oQueue->meta()['pending']>0 && (!$bMovePending || $aNew['enabled'])) throw new \RuntimeException('Drain or discard the pending queue before changing destination.');
            $sCipher=(!$bChanged && !$bRemove)?$aOld['secret']:'';
            if ($sSecret!=='') $sCipher=$this->oQueue->encrypt($sSecret);
            ForwardSettings::validateSecret($aNew,$this->oQueue->decrypt($sCipher));
            if ($aNew['enabled'] && (!$aOld['settings']['enabled'] || $aNew['levels']!==$aOld['settings']['levels'] || $aNew['apps']!==$aOld['settings']['apps'])) {
                $aState=$this->oStats->collect($this->oStats->path());
                if ($aState['remaining']!==0) throw new \RuntimeException('Complete statistics collection before enabling external logging.');
            }
            $this->oQueue->writeProfile(['settings'=>$aNew,'secret'=>$sCipher]);
            if ($bChanged) {
                $aMeta=$this->oQueue->meta();$aMeta['retryAt']=0;$aMeta['failures']=0;$aMeta['lastResult']='ready';$this->oQueue->writeMeta($aMeta);
            }
            return $this->get();
        });
    }


    // -------------------------------------------------------------------
    /** Odešle výhradně umělou testovací zprávu, bez skutečných údajů. @param int $nNow Čas. @return array Stav. */
    public function test(int $nNow): array {
        return $this->oStats->locked(function() use ($nNow): array {
            $aProfile=$this->oQueue->profile();ForwardSettings::validateTarget($aProfile['settings']);
            $aMeta=$this->oQueue->meta();
            if ($nNow-$aMeta['lastTest']<30) throw new \RuntimeException('Wait before sending another test.');
            $aMeta['lastTest']=$nNow;$this->oQueue->writeMeta($aMeta);
            $sRaw=json_encode(['time'=>gmdate('Y-m-d\TH:i:s\Z',$nNow),'level'=>1,'app'=>'hc_hclogmanager','message'=>'Hc LogManager: external logging test','test'=>true],JSON_THROW_ON_ERROR);
            $sResult=$this->oTransport->send($aProfile['settings'],$this->oQueue->decrypt($aProfile['secret']),$sRaw,bin2hex(random_bytes(16)));
            return $this->get()+['testResult'=>$sResult];
        });
    }


    // -------------------------------------------------------------------
    /** Vyprazdňuje frontu v omezeném čase; při neúspěchu zachová první řádek. @param float $fDeadline Časový limit. @param array $aProfile Profil. @param int $nLimit Limit zpráv. @return void */
    private function drain(float $fDeadline,array $aProfile,int $nLimit): void {
        $sSecret=$this->oQueue->decrypt($aProfile['secret']);
        for ($nIndex=0;$nIndex<$nLimit && microtime(true)<$fDeadline;++$nIndex) {
            $aMeta=$this->oQueue->meta();$nNow=time();
            if (!$aMeta['pending'] || $aMeta['retryAt']>$nNow) break;
            $aRow=$this->oQueue->first();
            if (!$aRow) throw new \RuntimeException('External logging unavailable.');
            $aMeta['retryAt']=$nNow+60;$aMeta['lastResult']='sending';$this->oQueue->writeMeta($aMeta);
            $sResult=$this->oTransport->send($aProfile['settings'],$sSecret,$this->oQueue->decrypt($aRow['payload']),$aRow['event_id']);
            if (in_array($sResult,['accepted','sent'],true)) $this->oQueue->acknowledge($aRow,$aMeta,$sResult,time());
            else {
                ++$aMeta['failures'];$aMeta['retryAt']=time()+min(3600,60*(2**min(6,$aMeta['failures']-1)));
                $aMeta['lastResult']=$sResult;$this->oQueue->writeMeta($aMeta);break;
            }
        }
    }


    // -------------------------------------------------------------------
    /** Běh cronu, bez závislosti na otevřeném prohlížeči. @return void */
    public function run(): void {
        $this->oStats->locked(function(): void {
            $aProfile=$this->oQueue->profile();
            if (!$aProfile['settings']['enabled']) return;
            $fDeadline=microtime(true)+10;
            $this->drain($fDeadline,$aProfile,100);
            if (microtime(true)<$fDeadline) {
                try {$this->oStats->collect($this->oStats->path());}
                catch (\Throwable) {return;}
                $this->drain($fDeadline,$aProfile,100);
            }
        });
    }


    // -------------------------------------------------------------------
    /** Výslovné zahození fronty při vypnutém přenosu. @param bool $bConfirmed Souhlas. @return array Stav. */
    public function purge(bool $bConfirmed): array {
        return $this->oStats->locked(function() use ($bConfirmed): array {
            if (!$bConfirmed || $this->oQueue->profile()['settings']['enabled']) throw new \RuntimeException('Disable external logging before discarding the queue.');
            $this->oQueue->purge($this->oQueue->meta());return $this->get();
        });
    }
}
