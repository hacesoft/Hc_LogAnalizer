[English](../en/USER_GUIDE.md) · [Úvod projektu](../../README_CZ.md)

# Uživatelská příručka správce

## 1. Vyhledání záznamu

Otevřete Hc LogManager z navigace správce. Seznam je seřazený od nejnovějších záznamů. Modrým bočním ouškem otevřete levé výsuvné menu.

- Filtrujte podle závažnosti, ID aplikace, hledaného textu, aplikací HaCeSOFT a času.
- **Pouze HaCeSOFT** vyhledá ID začínající `hc_` nejen v poli aplikace, ale i v aplikační cestě požadavku a zdrojových souborech strukturované výjimky včetně trasování a předchozí výjimky. Při výběru konkrétního ID HaCeSOFT se používá stejná vazba. Například chyba evidovaná pod `index` se zobrazí, pokud její výjimka odkazuje na příslušnou aplikaci. V tabulce zůstane původní ID a pod ním se zobrazí související ID. Jde o souvislost, nikoli důkaz výhradní příčiny. Pouhá zmínka ve zprávě, argumentech nebo parametru URL nestačí. Pokud záznam neobsahuje žádný takový údaj, nelze ho automaticky přiřadit.
- Volba **Chyby a kritické** zobrazí úrovně 3 a 4 současně, i pokud je některá z nich v osobních předvolbách skrytá. Předvolby se nemění. Volba se kombinuje s ostatními filtry; platí i pro filtrovaný export a mazání.
- Rychlé volby: dnes, včera, poslední hodina, 2 hodiny, 24 hodin, 7 dní, 30 dní a vše. Dnes/včera používá místní den prohlížeče; ruční data jsou UTC. Stránkování a export zachovávají aplikovaný časový interval až do dalšího obnovení.
- Barevná počítadla úrovní zobrazují počty v aplikovaném rozsahu při respektování ostatních filtrů. Klikněte na úroveň, nebo na Celkem pro všechny povolené úrovně.
- Informační řádek uvádí počet záznamů na stránce, velikost logu, přeskočené neúplné/nečitelné záznamy a bilanci výběru na stránce a z filtrovaných. Filtrované součty nemusejí být dostupné do dokončení čtení.
- Tlačítkem **Otevřít** u řádku prohlédnete úplný JSON včetně výjimek a trasování. Pokračujte tlačítkem **Starší záznamy**; řídký filtr může vyžadovat další omezené dávky.

| Úroveň | Význam |
|---|---|
| 0 – Ladění | Podrobná diagnostická aktivita |
| 1 – Informace | Informační zprávy |
| 2 – Varování | Možné problémy |
| 3 – Chyba | Chyby |
| 4 – Kritická | Kritická selhání |

## 2. Výběr a export

Zaškrtněte požadované řádky. Zaškrtávátko v záhlaví vybere aktuální stránku, nikoli celý filtrovaný log. Po označení se vedle počítadel zobrazí kontextové akce: **Smazat** otevře předvolený potvrzovací formulář, **Export** stáhne označené záznamy a **Invertovat výběr** obrátí zaškrtnutí na aktuální stránce. Při změně stránky nebo obnovení se výběr zruší.

V **Nastavení → Zálohování a export** zvolte JSON, TXT nebo CSV a exportujte označené nebo všechny odpovídající aplikovanému filtru. Pro individuální zálohu označte jeden řádek a exportujte jej. JSON zachovává plnou diagnostickou strukturu; CSV chrání proti tabulkovým vzorcům a obsahuje úplné záznamy. Stažený soubor je v počítači správce. Filtrovaný export je omezen 16 MiB kompaktních záznamů, 10 000 položkami a 250 stránkami; při dosažení limitu zúžte filtr. Před sdílením vždy prohlédněte obsah.

## 3. Zobrazení a widget

V **Nastavení → Zobrazení** nastavte viditelnost úrovní pro osobní prohlížeč a export, barvy voličem či HEX, barvení celých řádků nebo indikátorů a zobrazení počítadel. Jde o osobní předvolby, nikoli konfiguraci protokolování serveru. Poslední záložkou je **O aplikaci**.

**Formát data a času** ve stejné záložce určuje zobrazení sloupce Čas. Výchozí maska `DD.MM.YYYY HH:mm:ss` používá místní čas prohlížeče včetně letního času; lze přepnout na UTC. Zadejte vlastní masku (nejvýše 64 znaků) nebo použijte nabízené příklady a zkontrolujte živou ukázku:

| Maska | Ukázka pro UTC |
|---|---|
| `DD.MM.YYYY HH:mm:ss` | 15.01.2025 12:34:56 |
| `YYYY-MM-DD HH:mm:ss` | 2025-01-15 12:34:56 |
| `HH:mm:ss` | 12:34:56 |
| `YYYY-MM-DD HH:mm:ss.SSS Z` | 2025-01-15 12:34:56.123 +00:00 |
| `ISO` | Původní časový údaj z logu bez převodu |

Tokeny: `YYYY`/`YY` rok, `MM` měsíc, `DD` den, `HH` hodiny (24h), `mm` minuty, `ss` sekundy, `SSS` milisekundy, `Z` posun pásma. Oddělovače mohou být mezera, tečka, čárka, dvojtečka, pomlčka, podtržítko, lomítko, závorky a T. Nepodporovaná maska se neuloží. Při neplatném nebo nejednoznačném časovém údaji zůstává původní hodnota. Najetím na buňku zobrazíte původní čas; kompletní detail, exporty, filtry, denní statistiky UTC, mazání a časování NTFY nejsou touto předvolbou ovlivněny. Každý správce má vlastní předvolbu; Obnovit výchozí obnoví i masku a pásmo.

Kompaktní widget přidáte jako správce v přizpůsobení Přehledu Nextcloudu výběrem **Hc LogManager**. Zobrazuje cestu k logu, velikost, počty a přeskočené záznamy, tlačítka Obnovit a Otevřít log. Po otevření/obnovení spustí omezené čtecí počítání, nikoli trvalé periodické čtení či mazání. Kliknutím na kartu **Chyby a kritické** otevřete aplikaci v nové kartě prohlížeče s oběma úrovněmi za celý dostupný log. Widget ukazuje současný obsah logu; [historické statistiky](STATISTIKY.md) jsou samostatný databázový přehled.

## 4. Statistiky a poznámky

V levém menu otevřete **Statistiky**. [Návod ke statistikám](STATISTIKY.md) popisuje denní historii, rozdíl mezi událostí z logu a pozorovanou změnou verze i chybějící údaje.

## 5. Potvrzované čištění

Použijte **Nastavení → Mazání logu** nebo rychlé Smazat. Vyberte jeden rozsah: zvolené úrovně z celého aktivního logu, označené řádky aktuální stránky, všechny záznamy odpovídající aplikovaným filtrům nebo celý log včetně nečitelných záznamů. Zkontrolujte odhad rozsahu a globální politiku záloh. Zvolte samostatnou zálohu pro tuto operaci, projděte všechna tři potvrzení a odešlete až po ověření.

Živé čištění je experimentální a může se střetnout s externím zapisovačem. I bez volitelné zálohy smazaných řádků se ponechá původní obnovovací soubor; zkontrolujte výsledek a cestu obnovy. Po přerušené operaci neopakujte požadavek bez rozmyslu. Podrobnosti o retenci, limitech a obnově jsou v [datech a zálohách](03_DATA.md) a [čištění a obnově](../CLEANUP.md). Offline postup vyžaduje zastavení všech zapisovačů.

## 6. Plánovaná údržba

Otevřete **Nastavení → Plány údržby → Přidat plán**. Plány jsou globální pro instalaci Nextcloudu a mohou je spravovat skuteční správci. Nejde o osobní předvolbu zobrazení. Nová instalace ani aktualizace sama žádný aktivní plán nevytvoří.

1. Zadejte název plánu a zaškrtněte jednu nebo více úrovní (Ladění, Informace, Varování, Chyba, Kritická).
2. Vyberte akci: **Pouze záloha** zkopíruje odpovídající úplné záznamy a aktivní log nezmění; **Pouze mazání** odstraní odpovídající záznamy bez samostatné zálohy smazaných řádků; **Záloha a následné mazání** připraví selektivní zálohu před zveřejněním náhradního logu. Pokud požadovanou zálohu nelze úspěšně připravit, mazání se neprovede.
3. Zvolte denní nebo týdenní četnost, u týdenní den v týdnu, čas a časové pásmo IANA (např. `Europe/Prague` nebo `UTC`). Nový plán převezme návrh pásma z prohlížeče.
4. Aktivujte plán. U mazacích akcí výslovně potvrďte rozsah automatického mazání a zvolenou variantu zálohy. Uložení pouze změní konfiguraci, nespustí operaci okamžitě.
5. Karta plánu zobrazuje stav, příští termín, výsledek posledního běhu, počty a případné relativní cesty zálohy a obnovy. Tlačítkem Obnovit načtete aktuální stav serveru. Úpravou můžete plán pozastavit, znovu aktivovat nebo změnit. Odstranění plánu nesmaže žádná logová data ani zálohy.

Například plán Informace v neděli ve 03:00 může provádět zálohu a následné mazání; další plán Chyba a Kritická v pátek v 19:00 může pouze zálohovat. Lze vytvořit až 20 plánů a jejich úrovně se mohou překrývat. Pokud záleží na pořadí, volte rozdílné časy. Plány se shodným termínem se řadí pouze záloha, záloha a následné mazání, pouze mazání; při jednom běhu cronu se zpracuje nejvýše jeden splatný plán. Pozdější překrývající se plán pracuje s logem ve stavu při svém skutečném spuštění.

**Rozsah a časování.** Každý plán působí na vybrané úrovně v celém aktivním logu v okamžiku spuštění, bez ohledu na stáří záznamu, aplikaci a filtry právě zobrazené v prohlížeči. Nečitelné řádky zůstávají zachovány; nedokončený poslední řádek operaci zastaví. Pouhá záloha kopíruje všechny odpovídající záznamy, které v logu stále jsou; nejde o inkrementální zálohu, a proto se záznamy v dalších zálohách mohou opakovat. Prázdná záloha se nevytváří. Platí stejný limit snímku 64 MiB jako při živém čištění. Úloha údržby má minimální interval kontroly jedné minuty, skutečný čas spuštění závisí na četnosti Nextcloud cronu a zatížení serveru. Prohlížeč nemusí být otevřený. Pokud byl termín zmeškán, při pozdějším běhu se plán provede jednou a naplánuje nejbližší budoucí termín, nikoli každé zmeškané opakování. Uložením aktivního plánu se nastaví první budoucí termín. Při posunu na letní čas se neexistující čas posune vpřed; opakovaná hodina při návratu nemá dva běhy.

**Bezpečnost a retence.** Operace jsou serializovány spolu s ručním čištěním a sběrem statistik. Před manipulací se soubory se běh rezervuje v databázi. Při chybě, přerušení nebo stavu vyžadujícím kontrolu se plán pozastaví; problém nejprve vyřešte a plán výslovně znovu aktivujte. Pád po rezervaci se považuje za přerušený běh, který se automaticky neopakuje. Pokud je společný zámek obsazen ještě před rezervací, plán zůstane splatný. Živé mazání zůstává experimentální, protože externí zapisovači nemusejí respektovat aplikační zámek. Obnovovací snímky chrání souběžné zápisy; před dalším mazáním zkontrolujte cesty obnovy a [čištění a obnovu logu](../CLEANUP.md). Všechny plánované zálohy se započítávají do stejné globální retence jako ruční zálohy. I při pouhém mazání se nejprve zachová původní obnovovací snímek. Denní historie a agregované čítače notifikací zůstávají zachovány stejně jako u ručního čištění. Podrobnosti o retenci a soukromí uvádějí [data a zálohy](03_DATA.md).

## 7. Notifikace NTFY

Nastavení → Notifikace NTFY nabízí vlastní volitelný profil každého správce, test zprávy, dávkování, denní souhrny a alarm. Celý postup, příklady a bezpečnostní omezení jsou v [návodu NTFY](NTFY.md).

**Nastavení → Notifikace Nextcloudu** nabízí stejné volby úrovní, časování a alarmů nezávisle, přímo do zvonečku. Nepotřebujete externí server ani token. Viz [návod k notifikacím](NTFY.md).

## 8. Řešení problémů

- Chybí navigace/widget: přihlaste se jako skutečný správce Nextcloudu; ověřte aktivaci a kompatibilitu aplikace a Core.
- Log není dostupný: na serveru zkontrolujte nakonfigurovanou cestu, typ protokolování a oprávnění. Adresář nesmí být veřejný.
- Prázdné nebo neúplné výsledky: resetujte filtry, zkontrolujte povolené úrovně a hlášení o přeskočených/částečně prohledaných záznamech, pokračujte na starší položky.
- Statistiky mají zpoždění: ověřte cron, použijte **Zpracovat log nyní** a zkontrolujte stav sběru nebo upozornění na mezeru.
- Konflikt při čištění: zachovejte obnovovací soubory a ověřte, zda zapisovač nevytvořil jiný aktivní log. Prostudujte [postup obnovy](../CLEANUP.md).

Od verze 1.2.2 využívá dialog téměř celou plochu okna. Dlouhé názvy se zalamují a záhlaví zůstává viditelné při posouvání tabulky. Šířku sloupce změníte tažením svislého oddělovače v jeho záhlaví; funguje také dotyk a šipky na klávesnici (Shift pro větší krok). Při menším okně posouvejte tabulku vodorovně. Tlačítko **Obnovit šířky sloupců** vrátí automatické rozložení podle dostupného prostoru. Ruční šířky zůstávají při opětovném otevření přehledu do obnovení stránky.

[Instalace](01_INSTALACE.md) · [Data a zálohy](03_DATA.md)

Na desktopu karta Mazání logu seskupuje rozsah a zálohu vedle sebe; všechna tři povinná potvrzení a tlačítko mazání jsou pod nimi. Volby úrovní se zobrazí jen pro příslušný rozsah, na úzkých displejích jsou skupiny pod sebou.

## 7. Externí logování (od 1.2.0)

Na rozdíl od NTFY a nativních notifikací předává externí logování **úplné jednotlivé JSON záznamy** včetně výjimek, trasování a ostatních původních polí. Mohou obsahovat osobní údaje, IP adresy, cesty k souborům nebo přihlašovací údaje. Použijte důvěryhodný server s řízeným přístupem, přednostně šifrovaný přenos; na přijímači nastavte také přístup a retenci. Globální nastavení je dostupné pouze správci a při instalaci i aktualizaci je ve výchozím stavu vypnuté.

1. Otevřete Nastavení → Externí logování. Vyberte protokol, cíl a název zdroje, například `Nextcloud`.
2. Označte všechny úrovně nebo jednotlivé kategorie. Volitelně napište přesná původní ID aplikací oddělená čárkou; prázdné pole znamená všechny aplikace. Každý stejný záznam se odesílá samostatně, bez seskupování a potlačování duplicit. Úrovně Nextcloudu odpovídají Syslog debug (7), info (6), warning (4), error (3) a critical (2).
3. Cíl uložte ještě při vypnutém logování a odešlete testovací zprávu. Obsahuje pouze umělé testovací údaje. Zkontrolujte ji přímo na přijímači; úspěšný zápis do socketu sám o sobě nedokazuje příjem.
4. Zapněte logování a potvrďte souhlas. Při prvním zapnutí se historie nepřehrává; sběr statistik musí nejprve dosáhnout konce aktuálního úplného logu. Poté se každý nově přečtený odpovídající řádek zařadí do fronty, včetně řádků zachycených při čištění aplikací. Nextcloud musí mít funkční cron, skutečný čas odeslání závisí na jeho intervalu a objemu fronty.

### Příklady nastavení Graylogu

- **Syslog UDP, RFC5424, IPv4:** v Graylogu vytvořte vstup Syslog UDP na dostupném hostiteli a portu, např. `graylog.example.org:1514`. V LogManageru vyberte Syslog RFC5424 – UDP (IPv4), vyplňte zvlášť hostitele a port, kategorii např. local0 (16) a uložte. Tělem zprávy je původní JSON. Vstup musí být dosažitelný přes UDP. UDP přenáší bez šifrování a bez záruky, paket se může ztratit, fragmentovat nebo zkrátit na přijímači.
- **Syslog TCP/TLS:** odpovídající Syslog TCP vstup s počítáním délky rámce v bajtech. TLS vyžaduje certifikát důvěryhodný pro systém Nextcloudu a odpovídající názvu hostitele. Samotné TCP není šifrované; TCP ani TLS nepotvrzují zpracování přijímací aplikací.
- **GELF HTTP(S):** nastavte GELF HTTP vstup, např. `https://graylog.example.org/gelf` (doplňte skutečný port nebo cestu proxy). Pro soukromou síť povolte lokální cíl. Nešifrované HTTP vyžaduje výslovný souhlas a nesmí používat tajnou hlavičku. Autorizace je volitelná jen přes HTTPS; zadejte název hlavičky (Authorization nebo X-…) a hodnotu podle Graylogu. Certifikát se ověřuje, přesměrování se nesleduje. Původní JSON je v `full_message`, doplněný krátkým textem a samostatnými poli úrovně, aplikace a dalších údajů. HTTP 2xx znamená přijetí na koncovém bodě, nikoli jistotu indexace.

### Fronta, opakování a limity

Trvalá databázová fronta ukládá šifrované úplné záznamy před posunem společného kurzoru sběru. Kapacita je 50 000 záznamů nebo 128 MiB šifrovaných dat. Při zaplnění se odpovídající zprávy ponechávají v původním souboru, dokud není ve frontě místo; statistiky, notifikace a čištění aplikací se proto mohou opozdit. Externí rotace, odstranění či zkrácení logu může způsobit mezeru. Neplatné řádky a řádky větší než 1 MiB se evidují jako přeskočené. UDP datagram RFC5424 větší než 65 000 bajtů zůstane ve frontě a nezkracuje se. Přijímač může mít nižší limit. V takovém případě přejděte na TCP/TLS nebo GELF.

Doručování probíhá v omezených dávkách a po neúspěchu se interval opakování prodlužuje od jedné minuty po maximálně hodinu. Stav zobrazuje čekající záznamy, velikost fronty, počet přenesených, přeskočených a zahozených záznamů, poslední přenos, další pokus a případnou mezeru sběru. Zápis do socketu ani přijetí HTTP nezaručuje indexaci. Při pádu mezi přenosem a potvrzením v databázi či nejednoznačné síťové chybě může dojít k opakování; přesně jednou doručení není garantováno. Každý záznam ve frontě má stabilní ID události. Fronta přežije restart. Vypnutí zastaví odesílání a nové záznamy po dobu vypnutí se nezachytávají. Před změnou cíle nejprve vypněte logování. Pokud fronta obsahuje čekající záznamy, buď znovu povolte starý cíl a vyčkejte, až se fronta vyprázdní, výslovně schvalte přesunutí čekajících záznamů na nový cíl za vypnutého logování, nebo frontu výslovně zahoďte. Zahození fronty nemaže původní log, zahozené kopie se automaticky znovu nepřehrávají. Po kontrole nového cíle jej uložte a znovu zapněte.

Testovací zprávu lze poslat nejvýše jednou za 30 sekund; neobsahuje skutečné logy. Uložené tajemství se nezobrazuje. NTFY a nativní notifikace zůstávají nezávislé a nikdy neobsahují podrobná logová data.

## 8. Cron / úlohy na pozadí (od 1.2.1)

V levém menu otevřete **Cron / úlohy na pozadí**. Přehled pouze pro čtení zobrazuje registr úloh Nextcloudu, nikoli systémovou tabulku crontab, úlohy Dockeru ani historii všech minulých spuštění. Úlohy nevytváří, nespouští, nepřeplánovává, neodemyká ani nemaže. Všechny záznamy, včetně neidentifikovaných tříd či aplikací, jsou dostupné po stránkách po 100.

- Nahoře je nakonfigurovaný režim plánování (Cron, AJAX nebo Webcron), poslední aktivita plánovače zaznamenaná Nextcloudem a počet úloh odpovídajících filtrům.
- Řádek obsahuje původní PHP třídu, přesné číselné ID (uchovávané jako text), jméno a ID identifikované aplikace, stav jejího povolení, poslední zaznamenané spuštění, čas plánovače, rezervaci a zaznamenanou dobu běhu v sekundách.
- Lze hledat část názvu třídy nebo přesné číselné ID. Filtr aplikace vychází z jmenného prostoru, další filtr vybírá úlohy bez zaznamenaného spuštění, s předchozím spuštěním nebo s rezervací. Řadit lze podle třídy, spuštění, rezervace, doby běhu nebo ID vzestupně či sestupně. Obnovení načte aktuální registr, který se může mezi stránkami měnit.
- Příslušnost k aplikaci se odvozuje z metadat jmenných prostorů nainstalovaných aplikací. Třídy jádra mají vlastní označení. Neidentifikovaná aplikace může znamenat pozůstatek odinstalované aplikace nebo nestandardní jmenný prostor, nejde však o jednoznačný důkaz chyby. Argumenty úloh se záměrně ani nenačítají, protože mohou obsahovat soukromé údaje.
- Časy a doba běhu odpovídají právě uloženým údajům registru. Zaznamenané spuštění nepotvrzuje úspěšné dokončení; nula znamená nezaznamenané spuštění. Čas plánovače může být v budoucnosti (Nextcloud může odložit další kontrolu). Rezervace nepotvrzuje, že proces skutečně stále běží. Doba běhu je poslední uložená hodnota, nikoli časomíra aktuálního běhu. Data respektují osobní masku a časové pásmo správce.

Přehled je nezávislý na souborovém logu a funguje i při jeho nedostupnosti. Nevytváří vlastní historii všech spuštění ani neodhaduje další čas spuštění z domnělého intervalu úlohy.
