[English](../en/NTFY.md) · [Uživatelská příručka](UZIVATELSKA_PRIRUCKA.md)

# Notifikace NTFY

## Nastavení

Otevřete **Nastavení → Notifikace NTFY**. Funkce je po instalaci i aktualizaci vypnutá. Každý skutečný správce Nextcloudu má vlastní profil, cíl, výběr úrovní, časování, čekající počty a alarm. Nejde o nastavení běžných uživatelů; jejich požadavky API jsou odmítnuty. Nastavení viditelných úrovní prohlížeče logu ani jeho filtry nemění notifikace.

1. Zvolte veřejný server **ntfy.sh** nebo vlastní server (základní URL, bez kanálu, např. `https://ntfy.example.org`; případný podadresář reverzní proxy je možný).
2. Vyplňte kanál (topic), na nějž se v klientovi NTFY přihlásíte. Povolené znaky: A–Z, a–z, 0–9, podtržítko a pomlčka, délka 1–64. Nepoužívejte identitu osoby, název společnosti ani jiné citlivé údaje v názvu kanálu.
3. Je-li kanál chráněný, použijte NTFY přístupový token s oprávněním publikovat na tento kanál. Veřejný nechráněný kanál zpravidla token nevyžaduje. Samotné ověření pomocí tokenu nezmění nechráněný kanál na soukromý. Token je v Nextcloudu šifrován, nevrací se v API ani v rozhraní. Prázdné pole ponechá stávající token při stejném cíli, změna serveru/kanálu ho odstraní, pokud nezadáte nový. Odstranění lze zvolit také ručně. Token vyžaduje HTTPS.
4. Vyberte jednotlivé úrovně Ladění, Informace, Varování, Chyba, Kritická nebo Všechny. Výchozí volba je Varování, Chyba, Kritická.
5. Zvolte režim, časy a případně alarm. Uložte, poté klikněte na **Odeslat testovací zprávu**. Test je syntetický, nečte log, neovlivní počítadla, funguje i při vypnutých automatických notifikacích a je omezen na jeden pokus za 30 sekund. Úspěch znamená přijetí serverem NTFY (HTTP 2xx), nikoli potvrzení příjmu na telefonu.
6. Zapněte automatické notifikace a uložte. Aktivace vyžaduje dokončený sběr statistik. U velkého/neúplného logu nechte dokončit sběr na kartě Statistiky a pokus opakujte. Změna nastavení zahájí nové monitorovací období a zahodí čekající dávku původní konfigurace, aby nebyla nechtěně doručena na jiný kanál. Stejné nastavení bez změn stav neresetuje. Vypnutí zruší frontu, stará hlášení se při opětovné aktivaci neposílají.

## Dávky místo záplavy zpráv

V režimu **Seskupené notifikace** se od prvního nového záznamu sledují dva časy:

- **Doba klidu** (0–1440 minut, výchozí 5): každý nový záznam ze sledovaných úrovní znovu nastaví tento čas. Nula odešle dávku při nejbližším průchodu úlohy.
- **Maximální čekání** (1–1440 minut, výchozí 15): pevná hranice od prvního pozorovaného záznamu, nikdy se dalším záznamem neprodlužuje. Musí být rovna nebo větší než doba klidu.

Příklad: první chyba 10:00, další 10:03, 10:06, 10:09. Při klidu 5 min a maximu 15 min dávka může být připravena v 10:14, nejpozději od 10:15 je způsobilá k odeslání. Při pokračující záplavě nastaví limit nový termín pro další dávku až po potvrzeném odeslání. Časy začínají pozorováním záznamů, ne přesnou sekundou jejich vzniku.

## Denní souhrn a alarm

Režim **Denní souhrn** posílá jednu zprávu s počty všech zvolených kategorií, včetně nul. Režim **Dávky i denní souhrn** kombinuje průběžné dávky s celkovým souhrnem; denní souhrn záměrně zahrnuje i dříve oznámené počty. Neposílá se další samostatná dávka za stejné dosud čekající položky již pokryté souhrnem či alarmem.

Čas zadejte v přesném časovém pásmu IANA, například `Europe/Prague` a 20:00; první okno začíná aktivací, další okna běží od jednoho plánovaného souhrnu/uzavření k dalšímu. Při změně letního času se použije místní kalendář (ne pevně 24 hodin); pokud lokální čas neexistuje, PHP ho posune na existující čas. Po zpoždění či výpadku se zpracované počty shrnou společně v nejbližším úspěšném období; neposílá se fronta jednotlivých zmeškaných souhrnů. Okno vychází z času **zpracování agregovaných počtů**, nikoli striktně z časových razítek záznamů.

Alarm je volitelný a funguje v každém režimu. Správce zadává běžný denní počet **vybraných úrovní**, procento nárůstu a absolutní minimum. Běžný počet je ruční referenční hodnota, automaticky se nepřepočítává z historie.

```text
hranice = max(minimum, zaokrouhlení nahoru(běžný × (1 + nárůst / 100)))
pokud běžný = 0: hranice = minimum
```

| Běžně | Nárůst | Minimum | Alarm při |
|---:|---:|---:|---:|
| 0 | 100 % | 1 | 1 |
| 0 | 100 % | 5 | 5 |
| 30 | 100 % | 5 | 60 |
| 100 | 50 % | 5 | 150 |

Při dosažení hranice se ihned při příštím zpracování odešle alarm s nejvyšší prioritou, bez čekání na dobu klidu či denní termín. Úspěšný alarm se odešle nejvýše jednou za denní interval, i při dalším růstu. Ve výchozím stavu nahradí pravidelný denní souhrn v daném okně; zatrhnutím **Po alarmu poslat také denní souhrn** jej lze zachovat. V režimu dávek další nové záznamy pokračují v obvyklém dávkování. Při neúspěšném doručení platí společný interval opakování i pro alarm.

## Soukromí a bezpečnost

Zprávy mají pevný lokalizovaný nadpis Nextcloud, ikony úrovní, **výhradně celkový počet a počty vybraných závažností**; test má jen pevný text. Neodesílají se zprávy logu, výjimky, stack trace, uživatelská jména, IP adresy z logu, názvy aplikací, požadavky, soubory, poznámky, URL ani hostname Nextcloudu. Cíl tvoří zadaný kanál a vlastní server nebo ntfy.sh. Přístupový token se předává pouze v HTTPS autorizační hlavičce. Používají se priority (kritické a alarm 5, chyba 4, varování 3, ladění/info 2; denní zpráva a test 3).

Veřejný server může uchovávat zprávy a vidí síťová metadata připojení. Kdo zná nechráněný kanál, může se k němu přihlásit; použijte dlouhý náhodný název nebo chráněný kanál. Samotné počty a čas doručení mohou napovědět stav systému. Pro maximální soukromí používejte vlastní zabezpečený server. Odeslání na vlastní síťovou adresu je možné jen po explicitní volbě povolení lokálního cíle v tomto profilu; nevypíná se globální Nextcloud ochrana. Lokální HTTP bez tokenu je možné po povolení, ale není důvěrné; doporučuje se HTTPS s důvěryhodným certifikátem. Přesměrování nejsou následována a ověření TLS se nevypíná.

## Provoz a odolnost

- Používá se nativní úloha Nextcloudu (`SendNotifications`, minimální interval 60 sekund). Skutečná frekvence závisí na plánování Nextcloudu, například systémový CRON po pěti minutách znamená další zpoždění; nejde o přímé zpracování každé logovací události.
- Služba bere jen 5 monotónních počtů ze stejné DB transakce jako kurzor stávajícího sběru statistik. Vypnuté profily nezpůsobují další čtení logu ani odesílání. Neposílají se staré záznamy při aktivaci. Při ztrátě kurzoru se nejistý přírůstek přeskočí, zobrazí se příznak mezery. Výpadek nebo neúplný sběr může odeslání odložit.
- Při nedostupnosti NTFY zůstávají agregované počty uloženy a další pokus se odkládá o 5, 10, 20, 40 a nejvýše 60 minut. Po úspěchu se fronta aktualizuje. Neuchovávají se kopie logů ani jednotlivé zprávy. Zámky serializují cron, testy a ukládání profilů na jedné instanci se sdíleným datovým adresářem. Pokud server zprávu přijme, ale spojení se přeruší nebo proces skončí před potvrzením lokálního stavu, může po opakování vzniknout duplicitní notifikace; přesně jednou nelze síťové doručení garantovat.
- V kartě je stav, čekající počet, poslední úspěšné odeslání, další denní termín, případný další pokus a upozornění na neúplné počty. Obnovte tlačítkem, nikoli neustálým pollingem. Po odebrání správcovských práv či deaktivaci účtu se na profil dále neodesílá. Při opětovném přidělení práv zkontrolujte profil a obnovte sledování vypnutím/zapnutím.
- Pokud test neprojde: ověřte přesné URL serveru, kanál v mobilním klientovi, token, síťové spojení z Nextcloudu a důvěryhodnost certifikátu. Nesdílejte token ani detaily logu. Pokud test projde, ale automatické zprávy nechodí, ověřte zapnutou volbu, úrovně, zvolený režim a běh CRONu.

## Nativní notifikace Nextcloudu (od 1.0.24)

Otevřete **Nastavení → Notifikace Nextcloudu**. Tento volitelný osobní profil odesílá oznámení do vlastního zvonečku Nextcloudu prostřednictvím jeho nativního notifikačního API. Pro daný účet musí být povolena aplikace Oznámení (Notifications). Server NTFY, kanál ani token nejsou potřeba. Test lze poslat i před aktivací automatického doručování; po změně formuláře jej nejprve uložte. Kliknutí na zprávu otevře Hc LogManager.

Nastavte úrovně, režim (dávky, denní souhrn nebo obojí), dobu klidu a maximální čekání, místní čas a časové pásmo denního souhrnu a volitelný alarm. Všechna výše popsaná pravidla časování, počítání, opakování, mezery ve sběru a alarmů platí i pro tento profil. Například při běžném počtu 30 a nárůstu o 100 procent nastane alarm při 60 vybraných záznamech (s ohledem na nastavené minimum). Alarm odešle nejbližší dostupný běh cronu, nejde o okamžité zachycení zápisu do logu.

U nových profilů jsou oba kanály ve výchozím stavu vypnuty. Aktualizace zachová stávající nastavení NTFY, token i čekající počty. Každý kanál má vlastní aktivaci, filtry, časování, frontu, omezení testu, stav posledního odeslání a opakování po chybě. Lze zapnout jeden, oba nebo žádný; stejné úrovně v obou kanálech znamenají záměrně zprávu v každém z nich. Selhání jednoho transportu nezastaví druhý. Aktivací začíná sledování od aktuálního snímku statistik, nikoli od historických záznamů.

Nativní zpráva obsahuje pouze pevný lokalizovaný nadpis, počty vybraných úrovní a odkaz na aplikaci. Neobsahuje jednotlivé logové záznamy, přihlašovací údaje, výjimky ani údaje o uživatelích. Doručení zajišťuje Nextcloud, nikoli HTTP transport NTFY. Případné přeposílání a mobilní push spravuje Nextcloud a nastavení příjemce. Úspěšný stav znamená předání nativnímu API, ne přečtení nebo doručení do mobilu. Pokud aplikace Oznámení není dostupná, test hlásí neúspěch a automatické doručování uchová počty pro další pokus. Při přerušení po přijetí zprávy může výjimečně vzniknout duplikát. Již doručené zprávy zůstávají ve zvonečku do odstranění; vypnutí zastaví pouze další automatické doručování.
