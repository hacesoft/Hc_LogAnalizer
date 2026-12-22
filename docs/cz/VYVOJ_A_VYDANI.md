[English](../en/DEVELOPMENT.md) · [Úvod projektu](../../README_CZ.md)

# Vývoj a přispívání

## Struktura projektu

Identifikátor aplikace je `hc_hclogmanager`. Verzi, požadavky na platformu a odkazy projektu deklaruje [appinfo/info.xml](../../src/appinfo/info.xml).

| Adresář | Obsah |
|---|---|
| `src/` | Metadata, PHP, migrace, úlohy na pozadí, šablony, JS/CSS a jedenáct jazykových katalogů |
| `tests/` | Regresní testy |
| `scripts/` | Nástroje pro lokální sestavení a kontroly |
| `docs/` | Dokumentace a [offline nástroj pro čištění logu](../tools/) |

HC Shared App Core je samostatná závislost; viz [integrace Core](02_CORE.md).

## Lokální vývoj a testování

Požadavky: PHP 8.3+ s mbstring, Python 3, Node.js a POSIX shell. Stáhněte veřejný repozitář a z kořene projektu spusťte:

```sh
sh build-release.sh
```

Skript ověřuje metadata, lokalizaci, odkazy dokumentace a syntaxi a spouští regresní testy PHP a offline nástroje. GitHub CI provádí stejné kontroly. Lokální sestavení v adresáři `release/` je určené pro vývoj; oficiální aplikaci instalujte z katalogu aplikací Nextcloudu.

Změny testujte na izolované instanci Nextcloudu s fiktivními záznamy. Při zásazích do ukládání dat ověřte čistou instalaci i aktualizaci z předchozí verze, oprávnění správců, úlohy na pozadí i zachování stávajících dat. Před změnami čištění ověřte výměnu souboru, podporu souborového systému a souběh zapisovačů. Jednotkové testy tyto integrační zkoušky nenahrazují.

Katalog aplikací přebírá souhrn změn ze souboru `CHANGELOG.md` a jazykových variant, například `CHANGELOG.en.md` a `CHANGELOG.cs.md`, v kořeni aplikačního archivu. Každá verze musí mít neprázdnou sekci s nadpisem `## X.Y.Z`, který přesně odpovídá verzi v `appinfo/info.xml`. Udržujte veřejné souhrny v obou jazycích a ověřte, že finální aplikační archiv jazykové soubory obsahuje.

### Volitelná instalace na testovací Docker instanci

Na oddělené testovací instanci Nextcloudu v Dockeru nejprve zkontrolujte instalátor a vytvořte zálohu prostředí. Z kořene projektu spusťte:

```sh
sudo sh install.sh
```

Instalátor rozpoznává webový a cron kontejner Nextcloudu; název webového kontejneru lze zadat také výslovně. Připraví zdroje, ověří požadavky, zálohuje původní kód, zkontroluje kopii a vyvolá cílenou aktualizaci aplikace bez záměrné změny logů, režimu údržby nebo globálního upgradu Nextcloudu. Doprovodný `uninstall.sh` aplikaci deaktivuje a ponechá soubory i data. Pro běžnou instalaci z App Storu nejsou tyto skripty potřeba.

## Hlášení chyb a přispívání

Při hlášení chyby uveďte verzi aplikace, Nextcloudu a PHP, očekávané a skutečné chování a postup k reprodukci. Používejte fiktivní nebo anonymizované logy a snímky bez účtů, přístupových údajů, soukromých cest a údajů o infrastruktuře. S každou změnou udržujte aktuální testy i české a anglické návody.

[Hlášení chyb](https://github.com/hacesoft/Hc_LogAnalizer/issues) · [Uživatelská příručka](UZIVATELSKA_PRIRUCKA.md) · [API](API.md)
