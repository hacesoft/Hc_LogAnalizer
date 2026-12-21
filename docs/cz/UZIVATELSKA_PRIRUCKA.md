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

## 6. Notifikace NTFY

Nastavení → Notifikace NTFY nabízí vlastní volitelný profil každého správce, test zprávy, dávkování, denní souhrny a alarm. Celý postup, příklady a bezpečnostní omezení jsou v [návodu NTFY](NTFY.md).

## 7. Řešení problémů

- Chybí navigace/widget: přihlaste se jako skutečný správce Nextcloudu; ověřte aktivaci a kompatibilitu aplikace a Core.
- Log není dostupný: na serveru zkontrolujte nakonfigurovanou cestu, typ protokolování a oprávnění. Adresář nesmí být veřejný.
- Prázdné nebo neúplné výsledky: resetujte filtry, zkontrolujte povolené úrovně a hlášení o přeskočených/částečně prohledaných záznamech, pokračujte na starší položky.
- Statistiky mají zpoždění: ověřte cron, použijte **Zpracovat log nyní** a zkontrolujte stav sběru nebo upozornění na mezeru.
- Konflikt při čištění: zachovejte obnovovací soubory a ověřte, zda zapisovač nevytvořil jiný aktivní log. Prostudujte [postup obnovy](../CLEANUP.md).

[Instalace](01_INSTALACE.md) · [Data a zálohy](03_DATA.md)

Na desktopu karta Mazání logu seskupuje rozsah a zálohu vedle sebe; všechna tři povinná potvrzení a tlačítko mazání jsou pod nimi. Volby úrovní se zobrazí jen pro příslušný rozsah, na úzkých displejích jsou skupiny pod sebou.
