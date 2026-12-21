[English](../en/API.md) · [Vývoj](VYVOJ_A_VYDANI.md)

# Interní administrátorské API

Endpointy obsluhují rozhraní LogManageru, nikoli samostatně verzované veřejné integrační API. Autoritativní jsou [routes.php](../../src/appinfo/routes.php) a [kontrolery](../../src/lib/Controller/). Používají běžnou autentizovanou relaci správce Nextcloudu a ochranu CSRF. Nevystavujte je veřejným proxy, nevypínejte kontroly a nepřistupujte jako běžný účet. Podrobnosti JSON logu mohou být citlivé. Prefix je Nextcloudem generovaná URL pro `/apps/hc_hclogmanager` (může zahrnovat nakonfigurovaný webroot nebo `index.php`).

| Metoda a relativní cesta | Účel a argumenty |
|---|---|
| POST `/api/logs` | Omezená stránka logu; objekt `filters`, řetězec `cursor` (zpočátku prázdný) |
| POST `/api/counts` | Omezený sběr filtrovaných počtů; `filters`, `cursor` |
| POST `/api/dashboard` | Čtecí souhrn widgetu; `cursor` |
| GET `/api/settings` | Osobní nastavení zobrazení; nepovinný `namespace` musí být ID aplikace |
| PUT `/api/settings` | Uložení validovaných osobních `values`, nepovinný `namespace` |
| GET `/api/statistics` | Denní historie pro včetně UTC dat `from`, `to` (YYYY-MM-DD) |
| POST `/api/statistics/collect` | Sběr další omezené dávky; stav aktualizace a zbývající bajty |
| PUT `/api/statistics/note` | Společná poznámka dne `day`, `note` (prázdná text smaže, max. 2 000 znaků) |
| GET `/api/cleanup-policy` | Globální výchozí volba a maximální počet záloh |
| PUT `/api/cleanup-policy` | Boolean `backup`, celé číslo `limit` 1–100; může odstranit staré způsobilé zálohy |
| POST `/api/cleanup` | Potvrzená experimentální destruktivní operace, viz níže |

Osobní předvolby zobrazení zahrnují volitelná pole `timeFormat` (výchozí `DD.MM.YYYY HH:mm:ss`) a `timeZone` (`local` nebo `utc`, výchozí `local`). Starší předvolby bez těchto polí zůstávají platné; formát nemění žádný čas v datech API. Podporované masky viz [uživatelská příručka](UZIVATELSKA_PRIRUCKA.md).

Historie vrací `days` podle UTC dat; každý den má `counts` v pořadí úrovní 0–4, `note`, `events`. Stav zahrnuje `updated`, `started`, `gap`, `gapAt`, `skipped`, `remaining`. Kurzor částečného výsledku je neprůhledný; vracejte jej beze změny. Zastaralé výsledky načtěte znovu. Server určuje cestu logu ze své konfigurace.

`filters.level` přijímá také hodnotu `errors` pro úrovně 3 a 4 (v průniku s polem `levels`). `filters.hc` a konkrétní ID `hc_…` v `filters.app` vyhodnocují i strukturované související aplikace. Odpověď `/api/logs` obsahuje paralelní pole `relatedApps` se seznamem ID pro každý řádek; `rows` zachovává původní záznamy. Počítadla respektují ostatní filtry, ale počítají všechny úrovně samostatně. Stejné vyhodnocování platí pro filtrované čištění.

Čištění přijímá `scope` (`levels`, `selected`, `filtered` nebo `all`), odpovídající `levels`, `recordIds` nebo `filters`, `backup` (`create` nebo `decline`) a tři výslovná boolean potvrzení `confirmed`: `understand`, `scope`, `backup`. Nevytvářejte falešná potvrzení k obcházení rozhraní. Označené řádky používají fyzické identifikátory vydané serverem; neplatný či zastaralý výběr se odmítne. Výsledek může obsahovat cestu obnovy, bajty snímku a varování retence. Před opakováním zkontrolujte stav obnovy.

Datové endpointy používají cache-control no-store/private. Neplatné vstupy vracejí 400, zakázaný přístup 403 a konflikt nebo nedostupná data mohou vrátit 409. Middleware Nextcloudu může požadavek odmítnout dříve. Tato reference je popisná, autoritou zůstává kód.

## Osobní NTFY

- GET `/api/notifications`: vlastní nastavení a stav, pouze příznak uloženého tokenu.
- PUT `/api/notifications`: `values` (celý formulář), `token` (volitelný nový text), `removeToken` (boolean).
- POST `/api/notifications/test`: bez parametrů, test uloženého cíle, výsledek `ok` znamená HTTP přijetí.

Viz [mechanismus NTFY](NTFY.md). UID vždy určuje relace, nikoli klient.
