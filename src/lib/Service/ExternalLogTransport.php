<?php
/**
 * Přenos původního logového JSON záznamu přes RFC5424 nebo GELF.
 * Předpony: o objekt, a pole, s text, n číslo, h stream, b bool, m smíšená hodnota.
 * 2026-12-23 / 1.2.0: první verze.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Service;

use OCP\Http\Client\IClientService;

final class ExternalLogTransport {
    private const SEVERITY=[7,6,4,3,2];

    // -------------------------------------------------------------------
    /** Inicializuje nativního HTTP klienta. @param IClientService $oClients Klient. */
    public function __construct(private IClientService $oClients) {}


    // -------------------------------------------------------------------
    /** Přečte původní JSON; odmítne neplatný objekt nebo úroveň. @param string $sRaw Záznam. @return array */
    public static function record(string $sRaw): array {
        $aRecord=json_decode($sRaw,true,512,JSON_THROW_ON_ERROR);
        if (!is_array($aRecord) || !is_int($aRecord['level']??null) || !isset(self::SEVERITY[$aRecord['level']]))
            throw new \InvalidArgumentException('Invalid log record.');
        return $aRecord;
    }


    // -------------------------------------------------------------------
    /** Získá čas události bez domněnek z volného textu. @param array $aRecord Záznam. @return \DateTimeImmutable|null */
    private static function eventTime(array $aRecord): ?\DateTimeImmutable {
        if (!is_string($aRecord['time']??null) || !preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:?\d{2})$/D',$aRecord['time'])) return null;
        try {
            $oTime=new \DateTimeImmutable($aRecord['time']);
            $aErrors=\DateTimeImmutable::getLastErrors();
            return $aErrors && ($aErrors['warning_count'] || $aErrors['error_count']) ? null : $oTime;
        } catch (\Exception) { return null; }
    }


    // -------------------------------------------------------------------
    /** Zformátuje úplný RFC5424 záznam; JSON je původní MSG. @param array $aSettings Profil. @param string $sRaw JSON. @param string $sId ID události. @return string */
    public static function syslog(array $aSettings,string $sRaw,string $sId): string {
        $aRecord=self::record($sRaw);
        $oTime=self::eventTime($aRecord);
        $sTime=$oTime ? $oTime->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.u\Z') : '-';
        $sApp=is_string($aRecord['app']??null)?$aRecord['app']:'nextcloud';
        $sApp=substr(preg_replace('/[^\x21-\x7e]/','_',$sApp)??'nextcloud',0,48);
        if ($sApp==='') $sApp='nextcloud';
        return '<'.($aSettings['facility']*8+self::SEVERITY[$aRecord['level']]).'>1 '.$sTime.' '.$aSettings['source'].' '.$sApp.' - '.$sId.' - '.$sRaw;
    }


    // -------------------------------------------------------------------
    /** Vytvoří GELF 1.1 s nezkráceným původním záznamem. @param array $aSettings Profil. @param string $sRaw JSON. @param string $sId ID. @return array */
    public static function gelf(array $aSettings,string $sRaw,string $sId): array {
        $aRecord=self::record($sRaw);
        $mMessage=$aRecord['message']??'Nextcloud log';
        $sMessage=is_string($mMessage)?$mMessage:json_encode($mMessage,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
        $aPayload=['version'=>'1.1','host'=>$aSettings['source'],'short_message'=>mb_strcut($sMessage,0,4096,'UTF-8')?:'Nextcloud log',
            'full_message'=>$sRaw,'level'=>self::SEVERITY[$aRecord['level']],'_nextcloud_level'=>$aRecord['level'],'_event_id'=>$sId];
        $oTime=self::eventTime($aRecord);
        if ($oTime) $aPayload['timestamp']=(float)$oTime->format('U.u');
        foreach (['app','user','reqId','remoteAddr','url','method','version','time'] as $sKey) {
            if (is_string($aRecord[$sKey]??null) && strlen($aRecord[$sKey])<=8192) $aPayload['_nextcloud_'.$sKey]=$aRecord[$sKey];
        }
        return $aPayload;
    }


    // -------------------------------------------------------------------
    /**
     * Odešle jedinou zprávu; UDP a TCP znamenají pouze zápis do socketu.
     * @param array $aSettings Ověřený profil.
     * @param string $sSecret Rozšifrovaná hodnota volitelné hlavičky.
     * @param string $sRaw Úplný JSON.
     * @param string $sId Stabilní ID zprávy.
     * @return string accepted, sent, failed nebo oversized.
     */
    public function send(array $aSettings,string $sSecret,string $sRaw,string $sId): string {
        try {
            ForwardSettings::validateTarget($aSettings);ForwardSettings::validateSecret($aSettings,$sSecret);
            if ($aSettings['transport']==='gelf') {
                $aHeaders=['Content-Type'=>'application/json; charset=utf-8','User-Agent'=>'Hc LogManager'];
                if ($sSecret!=='') $aHeaders[$aSettings['header']]=$sSecret;
                $oResponse=$this->oClients->newClient()->post($aSettings['url'],[
                    'headers'=>$aHeaders,'body'=>json_encode(self::gelf($aSettings,$sRaw,$sId),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),
                    'allow_redirects'=>false,'timeout'=>5,'connect_timeout'=>3,'verify'=>true,'http_errors'=>false,
                    'nextcloud'=>['allow_local_address'=>$aSettings['allowLocal']],
                ]);
                $nCode=$oResponse->getStatusCode();
                return $nCode>=200 && $nCode<300?'accepted':'failed';
            }
            $sMessage=self::syslog($aSettings,$sRaw,$sId);
            $bUdp=$aSettings['transport']==='udp4';
            if ($bUdp && strlen($sMessage)>65000) return 'oversized';
            $sHost=$aSettings['host'];
            if ($bUdp) {
                $sHost=filter_var($sHost,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4)?$sHost:gethostbyname($sHost);
                if (!filter_var($sHost,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4)) return 'failed';
            }
            $bTls=$aSettings['transport']==='tls';
            $sEndpoint=($bUdp?'udp':($bTls?'tls':'tcp')).'://'.(str_contains($sHost,':')?'['.$sHost.']':$sHost).':'.$aSettings['port'];
            $oContext=stream_context_create($bTls?['ssl'=>['verify_peer'=>true,'verify_peer_name'=>true,'allow_self_signed'=>false,'peer_name'=>$aSettings['host']]]:[]);
            $hSocket=@stream_socket_client($sEndpoint,$nErrno,$sError,3,STREAM_CLIENT_CONNECT,$oContext);
            if (!$hSocket) return 'failed';
            try {
                stream_set_timeout($hSocket,3);
                // RFC6587/RFC5425: velikost v bajtech, bez dodatečných oddělovačů.
                $sFrame=$bUdp?$sMessage:strlen($sMessage).' '.$sMessage;
                $nWritten=0;
                $nDeadline=microtime(true)+5;
                do {
                    $nPart=@fwrite($hSocket,substr($sFrame,$nWritten));
                    if ($nPart===false || $nPart===0) return 'failed';
                    $nWritten+=$nPart;
                    if ($bUdp) return $nWritten===strlen($sFrame)?'sent':'failed';
                    if (microtime(true)>$nDeadline && $nWritten<strlen($sFrame)) return 'failed';
                } while ($nWritten<strlen($sFrame));
                return 'sent';
            } finally { fclose($hSocket); }
        } catch (\Throwable) {return 'failed';}
    }
}
