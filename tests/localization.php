<?php
/**
 * Regresní test vykreslení celé šablony s formátováním překladů jako v Nextcloudu.
 * Předpony: a pole, s řetězec, o objekt, b bool, n číslo.
 * 2026-12-21 / 1.0.19: zachytí chybu vsprintf při nepárovém znaku procenta.
 * 2026-12-21 / 1.0.20: kontrola nových prvků formátu času.
 * 2026-12-22 / 1.0.24: kontrola nativního formuláře.
 */
declare(strict_types=1);

namespace OCP {
    class Util {

        // -------------------------------------------------------------------
        /** Náhrada registrace stylu. @param string ...$aArgs Argumenty. @return void */
        public static function addStyle(string ...$aArgs): void {}


        // -------------------------------------------------------------------
        /** Náhrada registrace skriptu. @param string ...$aArgs Argumenty. @return void */
        public static function addScript(string ...$aArgs): void {}
    }
}

namespace {

    // -------------------------------------------------------------------
    /** Náhrada bezpečného výpisu šablony. @param mixed $oValue Hodnota. @return void */
    function p(mixed $oValue): void {
        echo htmlspecialchars((string)$oValue, ENT_QUOTES, 'UTF-8');
    }


    // -------------------------------------------------------------------
    /** Náhrada cesty obrázku. @param string ...$aArgs Argumenty. @return string Cesta. */
    function image_path(string ...$aArgs): string {
        return '/app.svg';
    }

    class TemplateLocalization {

        // -------------------------------------------------------------------
        /** Načte katalog. @param array $aTranslations Překlady. */
        public function __construct(private array $aTranslations) {}


        // -------------------------------------------------------------------
        /**
         * Napodobí formátování L10NString::format v Nextcloudu včetně prázdných parametrů.
         * @param string $sText Klíč.
         * @param array $aParameters Parametry.
         * @return string Přeložený a zformátovaný text.
         */
        public function t(string $sText, array $aParameters = []): string {
            return vsprintf($this->aTranslations[$sText] ?? $sText, $aParameters);
        }


        // -------------------------------------------------------------------
        /**
         * Vykreslí úplnou šablonu, včetně ovládacích prvků skrytých při startu.
         * @param string $sTemplate Cesta šablony.
         * @param bool $bCoreEnabled Dostupnost Core.
         * @return string HTML.
         */
        public function render(string $sTemplate, bool $bCoreEnabled): string {
            $l = $this; // Název proměnné předepsaný šablonovacím API Nextcloudu.
            $_ = ['version'=>'test', 'coreVersion'=>'test', 'coreEnabled'=>$bCoreEnabled];
            ob_start();
            try {
                require $sTemplate;
                return (string)ob_get_contents();
            } finally {
                ob_end_clean();
            }
        }
    }

    $sSrc = dirname(__DIR__).'/src';
    $aCatalogs = glob($sSrc.'/l10n/*.json');
    if (count($aCatalogs) !== 11) {
        throw new RuntimeException('Expected eleven translation catalogs.');
    }
    foreach ($aCatalogs as $sCatalog) {
        $aTranslations = json_decode(file_get_contents($sCatalog), true, 512, JSON_THROW_ON_ERROR)['translations'];
        $oLocalization = new TemplateLocalization($aTranslations);
        foreach ([true,false] as $bCoreEnabled) {
            $sHtml = $oLocalization->render($sSrc.'/templates/main.php', $bCoreEnabled);
            foreach (['hc-log-ntfy-increase','hc-log-ntfy-test','hc-log-native-test','hc-log-native-increase','hc-log-stat-load','hc-log-time-format','hc-log-time-zone','hc-log-time-preview'] as $sId) {
                if (!str_contains($sHtml, 'id="'.$sId.'"')) {
                    throw new RuntimeException(basename($sCatalog).': incomplete template, missing '.$sId);
                }
            }
        }
        echo 'PASS: template formatting '.basename($sCatalog).PHP_EOL;
    }
    echo 'PASS: localization (11 catalogs, Core enabled and disabled)'.PHP_EOL;
}
