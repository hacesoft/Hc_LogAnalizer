[English](../en/01_INSTALLATION.md) · [Úvod projektu](../../README_CZ.md)

# Instalace Hc LogManageru

## 1. Oficiální instalace (doporučeno)

1. Přihlaste se jako správce Nextcloudu. Použijte Nextcloud **35** a PHP **8.3 nebo novější**.
2. V nabídce **Aplikace** nainstalujte a povolte [HC Shared App Core](https://apps.nextcloud.com/apps/hc_shared_app_core), verze **0.31.7 nebo novější** (kontrakt/API v1).
3. Vyhledejte [Hc LogManager](https://apps.nextcloud.com/apps/hc_hclogmanager), ID `hc_hclogmanager`, a zvolte **Stáhnout a povolit**.
4. Otevřete Hc LogManager v navigaci správce Nextcloudu. Není zapotřebí samostatná databáze, Docker kontejner ani instalační skript.

Nextcloud obstará stažení, ověření podpisu, instalaci a nativní migraci aplikace. Nekopírujte surové zdrojové ZIPy do custom_apps. Není-li aplikace dostupná pro vaši verzi Nextcloudu, ověřte požadavky na kompatibilitu.

## 2. Požadavky serveru a ověření

- Souborové JSON protokolování (`log_type=file`). Cesta se určuje výhradně podle konfigurace serveru: `logfile`, jinak `nextcloud.log` v nakonfigurovaném datovém adresáři. Klient nemůže předat libovolnou cestu k souboru.
- Běžný lokální soubor logu čitelný Nextcloudem. Datový adresář i případný samostatný adresář logu musí být neveřejné a nepřístupné přes HTTP. Webový i cron proces musí používat stejný log, sdílený datový adresář, databázi a oprávnění.
- Pro úlohy na pozadí zvolte v Nextcloudu režim **Cron** a zajistěte pravidelné spouštění, obvykle každých pět minut. Statistická úloha má minimální interval 300 sekund; skutečný běh může být podle plánovače pozdější.
- Pro živé čištění je navíc nutný lokální souborový systém s hardlinky, běžná unixová oprávnění, prostor pro obnovovací soubory a možnost výměny logu v jeho adresáři. Podporovaný log má nejvýše 64 MiB. Čtecí prohlížeč a pravidelný sběr statistik používají vlastní omezené dávky.
- Ověřte, že běžný uživatel nemůže do aplikace, že se správci objeví widget a že statistiky dokáží zpracovat testovací záznam. Destruktivní operace zkoušejte nejprve na izolované testovací instanci.

## 3. Aktualizace a deaktivace

Před aktualizací zálohujte databázi, konfiguraci, soubory Nextcloudu a potřebné adresáře záloh/obnovy logů. Upřednostněte aktualizaci v nabídce **Aplikace**; vlastní tabulky vytvářejí a případně mění nativní migrace Nextcloudu. Při změně požadavku nejprve aktualizujte Core. Po aktualizaci ověřte instalovanou verzi, rozhraní správce, cron a statistiky. Běžné čištění logu historii statistik nemaže.

Deaktivace LogManageru není požadavkem na odstranění statistik ani uložených logů. Pro trvalé odstranění použijte běžné postupy vlastní instance Nextcloudu a samostatně rozhodněte o uchování dat.

## 4. Alternativní instalace

Je-li u vydání na GitHubu dostupný oficiální kompatibilní balíček, postupujte podle běžné ruční instalace aplikací Nextcloudu. Neupravujte oficiální instalační soubory ani nevypínejte integritní kontroly. Pro vývoj na testovací instanci slouží [vývoj a přispívání](VYVOJ_A_VYDANI.md).

[Uživatelská příručka](UZIVATELSKA_PRIRUCKA.md) · [Data a zálohy](03_DATA.md) · [Vývoj a přispívání](VYVOJ_A_VYDANI.md)
