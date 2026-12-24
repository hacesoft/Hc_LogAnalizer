# Hc LogManager – Správa logů Nextcloudu

[English](README.md) · **Česky**

Hc LogManager nabízí správcům Nextcloudu jednotné prostředí pro prohlížení souborových JSON logů, hledání chyb, export diagnostiky a uchovávání dlouhodobých denních statistik i po vyčištění aktivního logu.

## Funkce

- **Cron / úlohy na pozadí:** správcovský přehled registrovaných úloh Nextcloudu, příslušnosti k aplikacím, spuštění a stavu plánovače pouze pro čtení. Viz [úlohy na pozadí](docs/cz/UZIVATELSKA_PRIRUCKA.md#8-cron--úlohy-na-pozadí-od-121).
- **Externí logování:** volitelné předávání úplných jednotlivých záznamů přes Syslog RFC5424 nebo Graylog GELF HTTP(S), filtry úrovní/aplikací, šifrovaná fronta a test. Viz [externí logování](docs/cz/UZIVATELSKA_PRIRUCKA.md#7-externí-logování-od-120).
- **Prohlížeč logu:** filtry podle závažnosti, aplikace, textu a času; pět barevných počítadel úrovní, stránkování od nejnovějších a úplné JSON záznamy včetně podrobností výjimek.
- **Výběr a export:** bilance označených záznamů na stránce i z celého filtrovaného množství, kontextové akce Smazat, Export a Invertovat výběr, stažení JSON/TXT/CSV a kopírování JSON.
- **Widget Přehledu:** kompaktní widget pouze pro správce s nastavenou cestou k logu, velikostí, počtem čitelných záznamů, chybami a kritickými záznamy, všemi úrovněmi, přeskočenými záznamy a časem obnovení. Přímé otevření logu.
- **Notifikace NTFY:** volitelné osobní nastavení správce, výběr závažnosti, vlastní či veřejný server, dávky, denní souhrny a alarm nárůstu. Odesílají se jen agregované počty. Viz [nastavení NTFY](docs/cz/NTFY.md).
- **Notifikace Nextcloudu:** volitelné zprávy do zvonečku s vlastním výběrem úrovní, dávkováním, denními přehledy, alarmy a testem. Bez externího serveru. Viz [návod k notifikacím](docs/cz/NTFY.md).
- **Denní statistiky:** trvalá historie UTC, skládaný graf a denní tabulka, poznámky správce u jednotlivých dnů a automaticky rozpoznané aktualizace či události údržby. Zjištěné změny instalovaných verzí se odlišují od událostí zapsaných v logu.
- **Čištění a zálohování:** výslovně potvrzované experimentální živé čištění označených záznamů, úrovní, filtrů nebo celého logu. Globální výchozí volba zálohy a maximální počet spravovaných záloh (1–100, výchozí 5); nejstarší spravovaná volitelná záloha se odstraňuje automaticky. Samostatný obnovovací snímek chrání při souběhu se zapisovači.
- **Plány údržby:** více nezávislých denních nebo týdenních plánů podle závažnosti, pouze záloha, pouze mazání nebo záloha a následné mazání. Viz [plánovaná údržba](docs/cz/UZIVATELSKA_PRIRUCKA.md#6-plánovaná-údržba).
- **Osobní pracovní plocha:** výsuvné menu, individuální barvy a viditelnost úrovní, volitelná počítadla, nastavitelný formát data a času, místní čas nebo UTC a jazykové rozhraní v 11 jazycích.

**Důležité:** živé čištění je experimentální. Zapisovači Nextcloudu nesdílejí aplikační zámek. Samostatná záloha smazaných záznamů je volitelná, ale původní obnovovací snímek se i bez ní zpočátku zachová. Pro striktně kontrolované fyzické přepsání zastavte všechny zapisovače a použijte offline nástroj. Před mazáním si přečtěte [čištění a obnovu logu](docs/CLEANUP.md).

## Ukázka aplikace

![Prohlížeč logu, denní statistiky a widget Přehledu – fiktivní data](https://raw.githubusercontent.com/hacesoft/Hc_LogAnalizer/main/screenshot/01.png)

Prohlížeč logu, denní statistiky a widget Přehledu – fiktivní data.

## Začínáme

Nainstalujte a povolte **HC Shared App Core** 0.31.7 nebo novější. Hc LogManager jako správce nainstalujte z [katalogu aplikací Nextcloudu](https://apps.nextcloud.com/apps/hc_hclogmanager). Vyžaduje Nextcloud 35, PHP 8.3+ a lokální souborový JSON log. Pro pravidelné statistiky zajistěte běh úloh Nextcloudu na pozadí. Další databázový server ani Docker kontejner nejsou potřeba.

Podrobnosti o oficiální instalaci, aktualizaci a pokročilém nasazení najdete v [návodu k instalaci](docs/cz/01_INSTALACE.md).

## Dokumentace

| Návod | Obsah |
|---|---|
| [Instalace a požadavky](docs/cz/01_INSTALACE.md) | Oficiální instalace, Core, aktualizace a vývojová instalace |
| [HC Shared App Core](docs/cz/02_CORE.md) | Závislost a osobní předvolby rozhraní |
| [Uživatelská příručka](docs/cz/UZIVATELSKA_PRIRUCKA.md) | Filtry, výběr, export, widget a postup čištění |
| [Statistiky](docs/cz/STATISTIKY.md) | Denní historie, automatické události, poznámky a omezení sběru |
| [Notifikace NTFY](docs/cz/NTFY.md) | Nastavení, dávkování, denní souhrny a alarmy |
| [Zálohy a data](docs/cz/03_DATA.md) | Globální politika záloh, obnova, uložení a soukromí |
| [Čištění a obnova](docs/CLEANUP.md) | Podrobné bezpečnostní postupy pro živé i offline čištění (CZ/EN) |
| [Vývoj a přispívání](docs/cz/VYVOJ_A_VYDANI.md) | Struktura zdrojů, lokální testování a hlášení chyb |
| [API](docs/cz/API.md) | Administrátorské endpointy a formáty odpovědí |

## Projekt

[Nextcloud App Store](https://apps.nextcloud.com/apps/hc_hclogmanager) · [Historie změn](CHANGELOG.cs.md) · [Hlášení chyb](https://github.com/hacesoft/Hc_LogAnalizer/issues) · [Licence AGPL-3.0-or-later](LICENSE)

Hc LogManager je aplikace HaCeSOFT. Trvalý identifikátor aplikace je `hc_hclogmanager`; název repozitáře GitHub jej nemění.
