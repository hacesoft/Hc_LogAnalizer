[English](../en/API.md) · [Vývoj](VYVOJ_A_VYDANI.md)

# Interní administrátorské API

Endpointy obsluhují rozhraní LogManageru, nikoli samostatně verzované veřejné integrační API. Autoritativní jsou [routes.php](../../src/appinfo/routes.php) a [kontrolery](../../src/lib/Controller/). Používají běžnou autentizovanou relaci správce Nextcloudu a ochranu CSRF. Nevystavujte je veřejným proxy, nevypínejte kontroly a nepřistupujte jako běžný účet. Podrobnosti JSON logu mohou být citlivé. Prefix je Nextcloudem generovaná URL pro `/apps/hc_hclogmanager` (může zahrnovat nakonfigurovaný webroot nebo `index.php`).

| Metoda a relativní cesta | Účel a argumenty |
|---|---|
| GET `/api/background-jobs` | Čtecí registr úloh, katalog aplikací a stav plánovače; `search`, `app`, `status`, `sort`, `direction`, `page` od nuly; bez argumentů úloh |
| GET `/api/external-logging` | Globální profil, existence tajemství a stav fronty |
| PUT `/api/external-logging` | Ověřené `values`, volitelné `secret`, `removeSecret`, `confirmed`, `movePending` |
| POST `/api/external-logging/test` | Omezený syntetický test uloženého cíle |
| POST `/api/external-logging/purge` | Výslovné zahození čekajících kopií při vypnutí; `confirmed` |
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

## Globální plány údržby

- GET `/api/maintenance-plans`: všechny plány a maximální počet.
- PUT `/api/maintenance-plans`: `id` (prázdné při vytvoření), `revision` (0 při vytvoření), úplné `values`, boolean `confirmed`.
- POST `/api/maintenance-plans/remove`: `id`, `revision`; odstraní pouze konfiguraci.

Úplné hodnoty obsahují `name`, `enabled` (boolean), `levels` (neprázdné pole celých čísel 0–4), `action` (`backup`, `delete`, `backup_delete`), `frequency` (`daily`, `weekly`), `weekday` (celé číslo 1–7, pondělí–neděle), `time` (HH:mm) a `timezone` (IANA ID). Aktivace mazacího plánu vyžaduje výslovné potvrzení. Nevytvářejte falešné potvrzení k obcházení rozhraní. Plán obsahuje serverem přidělené ID, revizi, příští Unix čas (0 při pozastavení) a stav posledního běhu (nebo null). Revize se mění rovněž při běhu plánu; zastaralá úprava či odstranění vrátí 409. Žádný koncový bod nespouští plán okamžitě; Nextcloud cron rezervuje a vykoná splatný termín. Viz [plánovaná údržba](UZIVATELSKA_PRIRUCKA.md#6-plánovaná-údržba).

## Osobní NTFY

- GET `/api/notifications`: vlastní nastavení a stav, pouze příznak uloženého tokenu.
- PUT `/api/notifications`: `values` (celý formulář), `token` (volitelný nový text), `removeToken` (boolean).
- POST `/api/notifications/test`: bez parametrů, test uloženého cíle, výsledek `ok` znamená HTTP přijetí.

Viz [mechanismus NTFY](NTFY.md). UID vždy určuje relace, nikoli klient.

## Osobní nativní notifikace Nextcloudu

- GET `/api/native-notifications`: vlastní nastavení a stav doručování.
- PUT `/api/native-notifications`: `values` (celý formulář), stejná pole úrovní, časování a alarmu jako u NTFY, bez `server`, `url`, `topic` a `allowLocal`; bez tokenu.
- POST `/api/native-notifications/test`: bez parametrů; odešle pevný text do zvonečku přihlášeného správce i při vypnutém sledování. `ok` znamená přijetí nativním API.

Rozhraní vyžaduje aktivního správce a standardní ochranu Nextcloudu proti CSRF. Příjemce nelze zadat z klienta. Stav NTFY a nativních notifikací je oddělený.
