[English](../en/DEVELOPMENT.md) · [Úvod projektu](../../README_CZ.md)

# Vývoj a oficiální vydávání

## Struktura zdrojů a lokální kontroly

Stálé ID aplikace je `hc_hclogmanager`. Verzi, kompatibilitu Nextcloudu/PHP a veřejné odkazy deklaruje [appinfo/info.xml](../../src/appinfo/info.xml). Provozní zdroje jsou v `src/`: metadata a směrování, PHP služby/kontrolery, nativní migrace a úloha na pozadí, šablony, stálé JS/CSS assety, ikona a jedenáct jazykových katalogů. Core je samostatná závislost, nikoli přibalený kód.

Kořen repozitáře obsahuje dvojjazyčné návody, historii změn, licenci, vývojový instalátor, sestavovací skript a regresní testy. Samostatný offline nástroj je v [docs/tools](../tools/). Do zdrojového repozitáře nepatří podpisový soukromý klíč, certifikační tajemství, přístupový token, skutečné logy ani DB dump.

Lokální požadavky: PHP 8.3+ s mbstring, Python 3, Node.js a POSIX shell. Z čisté pracovní kopie spusťte:

```sh
sh build-release.sh
```

Kontrolují se metadata, jazykové katalogy, odkazy veřejné dokumentace, syntaxe PHP/JS/shell a regrese čtečky, čištění, widgetu, statistik a offline nástroje. V `release/` vzniknou nepodepsané lokální sestavovací artefakty. GitHub CI spouští stejnou kontrolu. Lokální simulace nedokládají nativní migrace, reálné plánování ani bezpečné souběžné zápisy. Před vydáním otestujte čistou instalaci Nextcloudu 35 i upgrade z předcházející verze a ověřte migrace, oprávnění správce, dostupnost Core, statistiky a politiku záloh v izolovaném prostředí. Zvláště ověřte skutečnou podporu hardlinků a chování při souběhu se zapisovači, než se bude doporučovat živé čištění.

## Vydávací balíky a podpis

Oddělujte zdroje a runtime:

- Ověřený veřejný zdrojový ZIP slouží pro GitHub, obsahuje dokumentaci, testy, sestavení a licenci. Není podepsanou instalovatelnou aplikací.
- Runtime archiv obsahuje jedinou kořenovou složku `hc_hclogmanager/`, s `appinfo/info.xml`, potřebným PHP a provozními soubory v očekávaných cestách včetně nativních migrací. Bez zdrojových návodů/testů/workflow a tajných údajů.
- Oficiálním balíkem pro Nextcloud je konečný podepsaný runtime TAR.GZ. Kontrolní součet i oddělený podpis balíku se musí vztahovat ke stejným bajtům. Lokální sestavovací artefakty jsou nepodepsané a nejsou oficiálním vydáním.

Vydavatel nejprve získá podpisový certifikát Nextcloudu pro neměnné ID `hc_hclogmanager`. Příslušný soukromý klíč uchová bezpečně mimo zdrojový strom; při žádosti o certifikát sdílí pouze žádost o podpis certifikátu. Oficiální dokumentace: [podpis kódu](https://docs.nextcloud.com/server/stable/developer_manual/app_publishing_maintenance/code_signing.html) a [proces vydávání](https://docs.nextcloud.com/server/stable/developer_manual/app_publishing_maintenance/release_process.html).

Všechny změny provozního obsahu dokončete **před** podpisem příkazem Nextcloudu `occ integrity:sign-app`. Ověřte vzniklý `appinfo/signature.json`, zabalte přesně podepsanou složku a ověřte shodu finálního TAR.GZ a odděleného podpisu SHA-512. Nezměněný TAR.GZ nahrajte k veřejnému GitHub Release, uchovejte kontrolní součet, poté ve formuláři vydání na Nextcloud App Store zadejte veřejnou přímou URL archivu a jeho podpis. Podepsaný archiv již nepřebalujte ani neupravujte. Registrace aplikace, vydání certifikátu a zveřejnění jsou kroky vydavatele; tento repozitář nepodepisuje ani nepublikuje automaticky.

V GitHubu i metadatech App Storu použijte stejné ID, verzi a licenci AGPL-3.0-or-later. Ověřte skutečnou veřejnou dostupnost dokumentace a případných deklarovaných screenshotů, dostupnost požadovaného Core a kompatibilitu podepsané aplikace s Nextcloudem 35. Vydání neoznačujte za dostupné, dokud není ověřená katalogová stránka a stažení.

[Specifikace metadat](https://docs.nextcloud.com/server/stable/developer_manual/app_development/info.html) · [Obrázky pro App Store](OBRAZKY_APPSTORE.md) · [API](API.md)
