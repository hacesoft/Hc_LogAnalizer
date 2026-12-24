# Historie změn

## 1.2.2 — 2026-12-23

- Celoplošný přehled Cronu s čitelnými názvy aplikací a tříd, zalamováním dlouhých údajů, pevnou hlavičkou a posuvem tabulky.
- Ruční nastavení šířky všech sloupců myší, dotykem i klávesnicí, automatické přizpůsobení a obnovení výchozích šířek.
- Aktualizováno všech 11 překladů, veřejná uživatelská příručka a regresní testy.

## 1.2.1 — 2026-12-23

- Správcovský přehled Cron / úlohy na pozadí všech registrovaných úloh Nextcloudu včetně neidentifikovaných tříd, s vlastníkem, přesným ID, posledním zaznamenaným spuštěním, časem plánovače, rezervací a dobou běhu.
- Vyhledávání, filtry aplikací a stavů, řazení, stránkování a aktivita plánovače; pouze pro čtení, bez vytváření či změn úloh a bez zpřístupnění jejich argumentů.
- Lokalizované rozhraní a česká i anglická dokumentace.

## 1.2.0 — 2026-12-23

- Volitelné externí logování do Graylogu a dalších přijímačů přes Syslog RFC5424 (UDP/IPv4, TCP, TLS) nebo GELF HTTP(S), s úplnými jednotlivými JSON záznamy, filtry úrovní a aplikací a testovací zprávou.
- Trvalá šifrovaná fronta, opakování, řízení zaplnění a stav přenosu; výslovný souhlas správce, bez potlačování duplicit a automatického přehrávání historie.
- Aktualizované vícejazyčné nastavení a česká i anglická dokumentace s nastavením přijímače a limity přenosu.

## 1.1.0 — 2026-12-22

- Volitelné notifikace NTFY: veřejný nebo vlastní server, kanál, nepovinný přístupový token, výběr úrovní logu a testovací zpráva.
- Nativní notifikace do zvonečku Nextcloudu s nezávislým osobním nastavením a testem; bez externího serveru a tokenu.
- Oba kanály podporují slučování zpráv s nastavitelnými časovými limity, denní souhrn ve zvolený čas, alarm při neobvyklém nárůstu počtu záznamů a opakování při selhání. Odesílají se pouze souhrnné počty, nikdy jednotlivé logové záznamy ani citlivé podrobnosti.
- Více automatických denních či týdenních plánů údržby podle závažnosti: záloha, mazání nebo záloha a následné mazání.
- Vylepšené filtrování aplikací HaCeSOFT, přímé otevření chyb a kritických záznamů z widgetu Přehledu a aktualizovaná česká a anglická dokumentace.

## 1.0.24 — 22. 12. 2026
- Volitelné nativní notifikace do zvonečku Nextcloudu s nezávislým osobním výběrem úrovní, dávkováním, denními souhrny, alarmy, testem, stavem a opakováním doručení. Nastavení NTFY zůstává zachováno. Pouze souhrnné počty bez obsahu logu.

## 1.0.23 — 21. 12. 2026
- Globální denní a týdenní plány podle úrovně: pouze záloha, pouze mazání nebo záloha a následné mazání. Aktivace, místní časové pásmo, přehled příštího a posledního běhu. Bez automaticky aktivovaných plánů při aktualizaci.
- Rezervace před spuštěním, bezpečné pozastavení po chybě či přerušení, společná retence, zachování historie a související dokumentace.

## 1.0.22 — 21. 12. 2026
- Filtr Pouze HaCeSOFT a konkrétní ID HaCeSOFT zahrnují i související aplikace z cesty požadavku a trasování výjimky. Původní ID zůstává zachováno.
- Karta Chyby a kritické na widgetu otevírá přímo společný filtr obou úrovní; stejná volba je v nabídce filtrů.

## 1.0.21 — 21. 12. 2026
- Aktualizována uživatelská, správcovská a vývojářská dokumentace v češtině a angličtině. Doplněna kontrola veřejné dokumentace a neutrální ukázka formátu času. Funkce aplikace beze změny.

## 1.0.20 — 21. 12. 2026
- Čitelný místní čas záznamů, osobní formátovací maska, UTC, původní ISO, živý náhled a zachování zdrojového času v detailu a exportu. Starší předvolby bez migrace.

## 1.0.19 — 21. 12. 2026
- Opraven pád vykreslení šablony při překladu popisku procentního nárůstu NTFY. Přidán regresní test formátování celé šablony pro všech 11 jazyků. Neplatné odpovědi API zobrazí lokalizovanou chybu a stav HTTP místo hlášení parseru JSON.
- Bez změn databáze a logiky notifikací.

## 1.0.18 — 21. 12. 2026
- Volitelné osobní notifikace NTFY: výběr úrovní, veřejný/vlastní server, kanál, šifrovaný token, test, dávkování s klidem a stropem, denní souhrn a alarm podle ručního základu, procenta a minima. Pouze agregované počty, perzistentní stav a opakování při výpadku.
- Bez změn DB schématu; stávající transakční kurzor sběru statistik doplněn o monotónní čítače. Lokalizace 11 jazyků a kompletní CZ/EN dokumentace.

## 1.0.17 — 20. 12. 2026
- Karta Mazání logu je na desktopu dvousloupcová: vlevo rozsah mazání, vpravo záloha pro operaci a globální politika, dole všechna tři bezpečnostní potvrzení s tlačítkem mazání. Volby úrovní viditelné pouze při příslušném rozsahu. Na úzké obrazovce zůstávají ovládací prvky dostupné v jednom sloupci. Bez změny API mazání a politiky záloh.
- Aktualizována ilustrační ukázka prohlížeče logu, statistik a widgetu.

## 1.0.16 — 20. 12. 2026
- Doplněna ilustrační ukázka prohlížeče logu, statistik a widgetu.

## 1.0.15 — 20. 12. 2026
- Přehledná veřejná dokumentace CZ/EN: instalace, Core, uživatelská příručka, statistiky, data a obnova, správcovské API a vývojářská příručka. Upřesněn rozdíl mezi rotací volitelných záloh a uchováním obnovovacích snímků a mezi automaticky pozorovanými změnami a událostmi z logu.
- Doplněny potvrzené odkazy GitHubu, hlášení chyb, repozitáře a dokumentace, odkaz autora a sjednoceny popisy App Store v 11 jazycích. Zachováno ID, licence, závislosti a stávající migrace.
- Doplněny automatické kontroly zdrojů a odkazů dokumentace.

## 1.0.14 — 20. 12. 2026
- Trvalé denní statistiky UTC v nativní databázi, pět úrovní, poznámky, rozpoznané aktualizace/údržba a pozorované změny instalovaných verzí. Minimální interval cronu pět minut a ruční sběr.
- Transakční checkpoint před čištěním; ponechané řádky se znovu nezapočítávají, známé pozdní zápisy se sbírají a možná mezera po externí výměně/zkrácení je signalizována.
- Globální výchozí zálohování (zapnuto), limit 1–100 spravovaných volitelných záloh (výchozí 5) a odstraňování nejstarších. Nezměněné úspěšné obnovovací snímky lze odstranit po 24 hodinách; změněné, přerušené a starší obnovy zůstávají chráněny.
- Jedenáct jazyků, původní widget a rychlé akce beze změny.

## 1.0.13 — 20. 12. 2026
- Kontextové akce vedle počítadel: Smazat otevře formulář s předvolenými označenými řádky, Export stáhne výběr a Invertovat výběr obrátí zaškrtnutí aktuální stránky. Na úzké ploše se akce přesunou pod počítadla.

## 1.0.12 — 20. 12. 2026
- Kompaktní widget, prostá označitelná cesta, těsnější položky, omezení výšky bez posuvníku a tlačítko Otevřít log na nové kartě.

## 1.0.11 — 20. 12. 2026
- Widget pouze pro správce: cesta, velikost, čitelné záznamy, chyby a kritické položky, pět úrovní, přeskočené záznamy a poslední aktualizace. Omezený čtecí sběr při otevření a obnovení, bez periodického čtení či mazání.

## 1.0.10 — 20. 12. 2026
- Živá bilance označených záznamů na stránce a z filtrovaného množství; používá dokončený snímek počtů.

## 1.0.9 — 20. 12. 2026
- Mazání označených řádků podle fyzické identity a otisku, nebo všech záznamů odpovídajících aplikovaným filtrům. Zachovány úrovně i celý log.
- Posílená bezpečnost experimentálního čištění: privátní adresář obnovy s manifestem, ponechání původního souboru, nepřepsání nově vzniklého aktivního logu, odmítnutí zastaralého či neúplného výběru. Běžná unixová oprávnění a zachování neplatných/nadlimitních řádků při selektivním čištění.
- Obnovení seznamu a počtů, výsledek a cesta obnovy; nativní souběh zapisovačů vyžaduje izolované ověření.

## 1.0.8 — 18. 12. 2026
- Experimentální API živého čištění pro správce (úrovně nebo celý log), volitelná samostatná záloha, povinný obnovovací soubor. Pozdní zápisy mohou zůstat v obnově. Limit 64 MiB a kontrola neúplných či nadlimitních řádků.

## 1.0.7 — 18. 12. 2026
- Časový rozsah samostatně nad počty; rychlé volby jedné a dvou hodin na začátku. Offline čištění beze změny.

## 1.0.6 — 18. 12. 2026
- Počty podle filtrů, přesné zobrazení rozsahu a volby poslední hodiny/dvou hodin. Offline čištění beze změny.

## 1.0.5 — 18. 12. 2026
- Okamžité časové předvolby dnes, včera, 24 hodin, 7 či 30 dní a vše; místní kalendářní den včetně letního času. Přesné časové meze zůstávají při stránkování a exportu; ruční UTC data jsou nadále podporována.

## 1.0.4 — 18. 12. 2026
- Kompaktní rychlé počty a filtry; nastavení se čtyřmi záložkami a stavem exportu.
- Potvrzované offline plány čištění úrovní nebo celého logu, tři potvrzení, volba zálohy. Offline nástroj validuje plán a váže otisk na log a konkrétní operaci; volitelný gzip archiv. Bez živého přepisování.

## 1.0.3 — 18. 12. 2026
- Výsuvné menu, společný dialog nastavení Core, barvy a náhledy, volitelná počítadla.
- Přesné počty nad snímkem, omezené dávky čtení, přeskočené nečitelné řádky, rychlé filtry; odstranění zastaralých výsledků a výběru.

## 1.0.2 — 18. 12. 2026
- Celoplošná pracovní plocha s levým výsuvným menu, osobní předvolby viditelnosti a barev pěti úrovní, režim barvení.
- Pokračování řídkého hledání do starších bloků, odlišení prázdného a částečného výsledku, export podle aktivních filtrů, individuální záloha označením řádku.
- Lokalizace všech jedenácti jazyků.

## 1.0.1 — 18. 12. 2026
- Jednotný Docker instalátor HaCeSOFT s automatickou detekcí web/cron, průběhem, zálohou kódu, kontrolními součty a rollbackem.
- Cílené nasazení bez globální aktualizace, změny režimu údržby nebo logů; bezpečná deaktivace.

## 1.0.0 — 18. 12. 2026
- Administrátorský prohlížeč, filtry závažnosti/aplikace/data/textu, plné podrobnosti logu.
- Export JSON/TXT/CSV vybraných nebo filtrovaných záznamů, individuální JSON a schránka.
- Samostatný offline nástroj s náhledem, potvrzením zastavení zapisovačů a volitelnou zálohou.
- Integrace Shared App Core; bez vlastní databáze a živého přepisování.
