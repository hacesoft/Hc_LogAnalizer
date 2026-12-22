[English](../en/03_DATA.md) · [Úvod projektu](../../README_CZ.md)

# Data, zálohování a obnova

## Globální nastavení záloh při mazání

Otevřete **Nastavení → Mazání logu → Globální nastavení záloh**. Tato konfigurace je společná všem správcům Nextcloudu na rozdíl od osobních předvoleb zobrazení.

| Nastavení | Výchozí hodnota | Účinek |
|---|---|---|
| Standardně zálohovat smazané záznamy | Zapnuto | Předvolí samostatnou zálohu při čištění |
| Maximální počet záloh | 5 | Ponechá nejnovější spravované volitelné zálohy; rozsah 1–100 |
| Uložit nastavení | — | Uloží politiku a ihned se pokusí provést retenci |

Přepínače zálohování pro konkrétní operaci umožňují změnit výchozí volbu. Příklad: při limitu pět se po dokončení šesté způsobilé zálohy smaže **nejstarší** způsobilá záloha, nikoli nová. Snížení limitu může ihned odstranit starší spravované zálohy. Retence se také spouští po úspěšném živém čištění a během úlohy statistik na pozadí. Vypnutí výchozí zálohy samo o sobě nevymaže všechny dřívější zálohy.

Plánovaná údržba používá výslovně zvolenou variantu akce v každém plánu. Pouhé zálohy i zálohy před mazáním sdílejí stejnou globální retenci. Viz [plánovaná údržba](UZIVATELSKA_PRIRUCKA.md#6-plánovaná-údržba).

## Tři různé druhy souborů

| Druh | Umístění a účel | Uchování |
|---|---|---|
| Stažený diagnostický export | Počítač správce; JSON/TXT/CSV | Spravuje uživatel, mimo serverovou rotaci záloh |
| Volitelná záloha odstraněných záznamů | `removed.log` v privátním adresáři operace vedle logu | Způsobilé spravované zálohy se omezují na nastavený počet |
| Obnovovací snímek | `original.log` v privátním adresáři operace s manifestem a značkou úspěchu | Zpočátku zůstává i bez volitelné zálohy; způsobilý nezměněný úspěšný snímek lze odstranit po nejméně 24 hodinách |

Automatická retence se vztahuje pouze na rozpoznané dokončené spravované operace. Změněné původní snímky, přerušené operace a starší obnovovací adresáře z doby před retencí vyžadují ruční kontrolu a mohou zabírat místo nad rámec nastaveného počtu záloh. Ochranná lhůta je preventivní opatření, nikoli důkaz uzavření všech externích zapisovačů. **Bez samostatné zálohy** tedy neznamená okamžitou nevratnou likvidaci všech kopií. Archivy offline nástroje mají samostatný režim.

Výsledek živého čištění uvádí cestu obnovy a délku původního snímku. Přesné postupy a omezení viz [čištění a obnova](../CLEANUP.md). Nezpřístupňujte adresáře obnovy přes HTTP a nemažte je bez kontroly. Uživatelský export je nezávislý na mazání a není úplnou zálohou databáze.

## Trvalé statistiky a osobní předvolby

Nativní migrace zakládají vlastní tabulky ve stávající databázi Nextcloudu pro denní agregace, stav sběru a globální plány údržby s výsledky posledního běhu. Autoritativním popisem schématu je [migrační kód](../../src/lib/Migration/). Poznámky a krátké popisky událostí jsou u počtů za den, kurzory a pozorování verzí pomáhají průběžnému sběru. Běžné čištění logu historii uchovává. Aplikace momentálně nemá samostatnou automatickou časovou retenci statistik. Databázi zálohujte v rámci standardních záloh Nextcloudu.

Předvolby zobrazení (barvy, viditelnost úrovní, počítadla a formát data a času) patří jednotlivým správcům a ukládají se do uživatelské konfigurace Nextcloudu. Politika záloh je v aplikační konfiguraci společné správcům. Deaktivace nemaže data.

## Soukromí a bezpečnost

Logy, exporty i obnovovací soubory mohou obsahovat jména, IP adresy, parametry požadavků, tokeny nebo detaily výjimek. Přístup je omezen na skutečné správce Nextcloudu; udržujte serverové adresáře logů mimo webově přístupné cesty. Nastavte odpovídající oprávnění souborů a záloh. Před sdílením prohlédněte a anonymizujte export; nepřipojujte skutečné logy k veřejným hlášením chyb. Automatické události ukládají omezené popisky, nikoli úplné kopie zpráv; ruční denní poznámky přesto mohou obsahovat citlivé údaje.

[Statistiky](STATISTIKY.md) · [Instalace](01_INSTALACE.md) · [Čištění a obnova](../CLEANUP.md)
