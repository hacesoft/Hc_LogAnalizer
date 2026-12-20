[English](../en/STATISTICS.md) · [Uživatelská příručka](UZIVATELSKA_PRIRUCKA.md)

# Denní statistiky

V levém menu otevřete **Statistiky**; při otevření se aplikace také pokusí o sběr. Zvolte datum Od/Do v UTC a použijte Použít / obnovit. Skládaný graf zobrazuje všech pět kategorií závažnosti po dnech a tabulka jejich počty, součet, denní poznámku i rozpoznané události. Výchozí rozsah zahrnuje posledních 30 UTC dnů; jednotlivý dotaz může mít mezi daty nejvýše 366 dnů. Rozsah je nezávislý na filtrech aktivního logu a osobní viditelnosti úrovní.

## Sběr a trvalá historie

- První sběr začíná čitelnými záznamy, které skutečně existují v nakonfigurovaném aktivním logu. Dříve odstraněné záznamy neregeneruje.
- Nativní úloha Nextcloudu se pokouší sbírat s minimálním intervalem pěti minut. **Zpracovat log nyní** zpracuje omezenou dávku (nejvýše 64 MiB od kurzoru na jeden průchod); velký log může potřebovat opakovaný sběr. Stav uvádí poslední aktualizaci, přeskočené záznamy a případné zbývající bajty.
- Počty jsou tříděné podle kalendářního dne UTC z časové značky a platné úrovně 0 až 4. Vyjadřují zapsané logové záznamy, nikoli počet unikátních incidentů nebo zasažených osob. Opakovaně zaznamenaná chyba či varování se započítá opakovaně.
- Aplikace ukládá agregované počty, krátké rozpoznané popisky událostí, pozorované verze, poznámky a stav sběru do stávající databáze Nextcloudu. Nevytváří v databázi druhou úplnou kopii surových záznamů.
- Před podporovaným živým čištěním sběr transakčně uloží původní snímek a kurzor výstupu. Neúspěšný checkpoint zabrání výměně. Ponechané řádky se znovu nezapočítají jen proto, že je aplikace přesunula. Sběr může zpracovat i pozdní zápisy ve známých obnovovacích souborech.
- Po vyčištění se aktuální a historické součty záměrně liší. Widget a počítadla filtrů popisují pouze aktivní soubor; historie zachovává dříve nasbírané počty.

## Poznámky a automatické události

U požadovaného dne zvolte úpravu poznámky, napište nejvýše 2 000 znaků a uložte. Uložení prázdné poznámky vymaže ruční text pro daný den, nikoli počty ani automatické události. Denní poznámka je společná všem správcům. Zaznamenejte například údržbu, upgrade, popis incidentu či změnu konfigurace. Neuvádějte hesla ani citlivé osobní údaje.

Sběr rozpoznává konkrétní vzory logových zpráv o aktualizacích aplikací, zahájení aktualizace Nextcloudu a režimu údržby. Samostatně porovnává pozorovanou verzi Nextcloudu a instalované verze povolených aplikací mezi sběry. Zjištěná změna verze patří ke dni UTC, kdy byla pozorována; není dokladem přesného času aktualizace. První sběr stanoví výchozí stav verzí. Rozpoznávání je konzervativní: aktualizace se může nezobrazit, pokud zpráva chybí nebo má jiný formát. Automatický popisek je pozorování, nikoli důkaz, že aktualizace způsobila nárůst chyb.

## Jak chápat mezery

Chybějící den před zahájením sběru není důkaz nulového počtu chyb. Upozornění na možnou mezeru značí, že log mohl být před zpracováním vyměněn, zkrácen či rotován. Odstraněné či nedostupné rotace, neplatné řádky, nepodporované časové značky, nadlimitní záznamy a změny mimo aplikaci mohou způsobit mezery či odlišné počty. Databáze není forenzní auditní stopa a nezaručí rekonstrukci trvale odstraněných údajů. Sledujte upozornění, zálohujte a před plánovanou údržbou nebo nezávislým čištěním spusťte sběr.

K trvalému uchovávání a souborové obnově viz [Data a zálohy](03_DATA.md) a [Čištění a obnova](../CLEANUP.md).
