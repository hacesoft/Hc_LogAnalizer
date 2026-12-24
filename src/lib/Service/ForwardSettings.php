<?php
/**
 * Validace konfigurace externího logování; žádné výchozí vzdálené cíle.
 * Předpony: a pole, s text, n číslo, b bool, m smíšená hodnota.
 * 2026-12-23 / 1.2.0: Syslog RFC5424 a GELF HTTP.
 */
declare(strict_types=1);
namespace OCA\HcHclogmanager\Service;

final class ForwardSettings {
    // -------------------------------------------------------------------
    /** Bezpečné výchozí nastavení, přenos vypnut. @return array Nastavení bez tajemství. */
    public static function defaults(): array {
        return ['enabled'=>false,'transport'=>'udp4','host'=>'','port'=>1514,'source'=>'Nextcloud',
            'facility'=>16,'levels'=>[2,3,4],'apps'=>'','url'=>'','allowLocal'=>false,'allowHttp'=>false,'header'=>''];
    }


    // -------------------------------------------------------------------
    /**
     * Ověří přesný formulář a nepřipustí injekci adresy ani hlavičky.
     * @param array $aInput Nastavení.
     * @return array Normalizované nastavení.
     */
    public static function validate(array $aInput): array {
        $aDefaults=self::defaults();
        if (array_diff_key($aInput,$aDefaults) || array_diff_key($aDefaults,$aInput)) throw new \InvalidArgumentException('Invalid external logging settings.');
        foreach (['enabled','allowLocal','allowHttp'] as $sKey) if (!is_bool($aInput[$sKey])) throw new \InvalidArgumentException('Invalid external logging settings.');
        foreach (['transport','host','source','apps','url','header'] as $sKey) {
            if (!is_string($aInput[$sKey]) || strlen($aInput[$sKey])>2048) throw new \InvalidArgumentException('Invalid external logging settings.');
            $aInput[$sKey]=trim($aInput[$sKey]);
        }
        if (!in_array($aInput['transport'],['udp4','tcp','tls','gelf'],true)
            || !is_int($aInput['port']) || $aInput['port']<1 || $aInput['port']>65535
            || !is_int($aInput['facility']) || $aInput['facility']<0 || $aInput['facility']>23
            || !preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_.-]{0,127}$/D',$aInput['source'])
            || !is_array($aInput['levels']) || !array_is_list($aInput['levels']) || count($aInput['levels'])>5) {
            throw new \InvalidArgumentException('Invalid external logging settings.');
        }
        foreach ($aInput['levels'] as $mLevel) if (!is_int($mLevel) || $mLevel<0 || $mLevel>4) throw new \InvalidArgumentException('Invalid external logging settings.');
        $aInput['levels']=array_values(array_unique($aInput['levels']));sort($aInput['levels']);
        if ($aInput['enabled'] && !$aInput['levels']) throw new \InvalidArgumentException('Invalid external logging settings.');
        $aApps=[];
        if ($aInput['apps']!=='') {
            foreach (explode(',',$aInput['apps']) as $sApp) {
                $sApp=trim($sApp);
                if (!preg_match('/^[a-zA-Z0-9_. -]{1,125}$/D',$sApp)) throw new \InvalidArgumentException('Invalid external logging settings.');
                $aApps[$sApp]=true;
            }
        }
        $aInput['apps']=implode(', ',array_keys($aApps));
        if ($aInput['header']!=='' && !preg_match('/^(?:Authorization|X-[a-zA-Z0-9-]{1,60})$/iD',$aInput['header'])) throw new \InvalidArgumentException('Invalid external logging settings.');
        if ($aInput['host']!=='' && !self::validHost($aInput['host'])) throw new \InvalidArgumentException('Invalid external logging settings.');
        if ($aInput['url']!=='') self::validateUrl($aInput['url'],$aInput['allowHttp']);
        if ($aInput['enabled']) self::validateTarget($aInput);
        return array_replace($aDefaults,$aInput);
    }


    // -------------------------------------------------------------------
    /** Ověří IP či DNS jméno bez portu nebo wrapperu. @param string $sHost Jméno. @return bool */
    private static function validHost(string $sHost): bool {
        return strlen($sHost)<=253 && (filter_var($sHost,FILTER_VALIDATE_IP)!==false
            || (preg_match('/^[a-zA-Z0-9.-]+$/D',$sHost) && filter_var($sHost,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME)!==false));
    }


    // -------------------------------------------------------------------
    /** Ověří GELF endpoint bez hesla, query, fragmentu a přesměrování. @param string $sUrl URL. @param bool $bAllowHttp Souhlas s HTTP. @return void */
    private static function validateUrl(string $sUrl,bool $bAllowHttp): void {
        if (strlen($sUrl)>512 || preg_match('/[^\x21-\x7e]|\\\\/',$sUrl)) throw new \InvalidArgumentException('Invalid external logging settings.');
        $aUrl=parse_url($sUrl);
        if (!is_array($aUrl) || !isset($aUrl['scheme'],$aUrl['host']) || !self::validHost(trim($aUrl['host'],'[]'))
            || ($aUrl['scheme']!=='https' && !($bAllowHttp && $aUrl['scheme']==='http'))
            || isset($aUrl['user']) || isset($aUrl['pass']) || isset($aUrl['query']) || isset($aUrl['fragment'])
            || (isset($aUrl['port']) && ($aUrl['port']<1 || $aUrl['port']>65535))
            || !preg_match('~^(?:/[a-zA-Z0-9_\~-]+(?:\.[a-zA-Z0-9_\~-]+)*)*/gelf/?$~D',$aUrl['path']??'')) {
            throw new \InvalidArgumentException('Invalid external logging settings.');
        }
    }


    // -------------------------------------------------------------------
    /** Ověří cíl před přenosem i při vypnutém sledování. @param array $aSettings Profil. @return void */
    public static function validateTarget(array $aSettings): void {
        if ($aSettings['transport']==='gelf') {
            self::validateUrl($aSettings['url'],$aSettings['allowHttp']);
        } elseif (!self::validHost($aSettings['host']) || ($aSettings['transport']==='udp4' && str_contains($aSettings['host'],':'))) {
            throw new \InvalidArgumentException('Invalid external logging settings.');
        }
    }


    // -------------------------------------------------------------------
    /** Kontrola hodnoty sdíleného tajemství, vždy jen přes HTTPS. @param array $aSettings Profil. @param string $sSecret Hodnota hlavičky. @return void */
    public static function validateSecret(array $aSettings,string $sSecret): void {
        if ($aSettings['transport']!=='gelf') {
            if ($sSecret!=='') throw new \InvalidArgumentException('Invalid external logging settings.');
            return;
        }
        if (($aSettings['header']==='')!==($sSecret==='') || strlen($sSecret)>1024 || preg_match('/[^\x20-\x7e]/',$sSecret)
            || ($sSecret!=='' && !str_starts_with($aSettings['url'],'https://'))) throw new \InvalidArgumentException('Invalid external logging settings.');
    }


    // -------------------------------------------------------------------
    /** Vybere skutečné záznamy, nikoli odvozenou související aplikaci. @param array $aSettings Profil. @param array $aRecord Záznam. @return bool */
    public static function matches(array $aSettings,array $aRecord): bool {
        if (!in_array($aRecord['level']??null,$aSettings['levels'],true)) return false;
        return $aSettings['apps']==='' || in_array($aRecord['app']??null,explode(', ',$aSettings['apps']),true);
    }


    // -------------------------------------------------------------------
    /** Identita příjemce a způsobu přenosu; změna nesmí přesměrovat starou frontu. @param array $aSettings Profil. @return array */
    public static function target(array $aSettings): array {
        return array_intersect_key($aSettings,array_flip(['transport','host','port','source','facility','url','allowLocal','allowHttp','header']));
    }
}
