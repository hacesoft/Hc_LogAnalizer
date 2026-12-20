# Log cleanup and recovery / Čištění a obnova logu

## Managed backup retention since 1.0.14 / Spravovaná retence od 1.0.14

Before replacing the live log, the active snapshot is collected into the daily DB history and the replacement file cursor is stored durably. A failed checkpoint aborts cleanup without changing the active path. Subsequent collection skips retained records and follows the old recovery inode for late writes. No separate backup means no `removed.log`; the original recovery file still protects against the live-writer race. A successful operation creates a completion marker. Only marked operations with a matching manifest are eligible for automated retention: the default five most recent optional backups (configurable 1–100) are kept. Once at least 24 hours have elapsed, an unchanged, non-active original with matching device, inode, snapshot length, mtime and digest may be removed; changed, interrupted and legacy directories remain for manual review. This is a conservative grace period, not proof that every external writer has closed its descriptor. For strict guarantees, stop all writers before physical cleanup. Cron, manual configuration save and successful cleanup trigger retention; the offline script remains independent.

Před výměnou se aktivní snímek uloží do denní DB historie a kurzor výstupu zapíše trvale. Neúspěšný checkpoint zastaví čištění bez změny aktivní cesty. Další sběr přeskočí ponechané záznamy a sleduje starý inode kvůli pozdním zápisům. Volba bez zálohy nevytvoří `removed.log`; původní snímek stále chrání před souběhem se zapisovačem. Po úspěchu vzniká značka dokončení. Automatická retence se vztahuje pouze na označené operace se shodným manifestem: zůstává standardně pět nejnovějších volitelných záloh (nastavení 1–100). Po nejméně 24 hodinách lze odstranit nezměněný neaktivní původní snímek se shodným zařízením, inode, délkou, mtime a hashem. Změněné, přerušené a starší adresáře zůstávají pro ruční kontrolu. Jde o konzervativní ochrannou lhůtu, nikoli důkaz uzavření všech externích deskriptorů. Pro striktní záruku zastavte všechny zapisovače před fyzickým čištěním. Retence se spouští cronem, uložením nastavení a po úspěšném čištění; offline skript je nezávislý.

## Experimental web cleanup / Experimentální webové čištění

Administrators can choose severity groups (whole active log), marked rows (current page only), applied filters (all matching records), or the entire active log. With filtered cleanup, apply the desired time, application, severity and text filters first. Check the displayed active scope and all three confirmations. A separate removed-record backup is optional, but the original file is always retained for recovery after a successful change. Files of up to 64 MiB on a local filesystem with hardlinks and ordinary Unix permissions are supported. Selective cleanup preserves malformed and oversized records. An unfinished final record aborts the operation. Read-only and export operations are unchanged.

Správce vybere skupiny úrovní (celý aktivní log), označené řádky (jen aktuální strana), aplikované filtry (všechny shody) nebo celý aktivní log. Pro filtrované mazání nejdříve použijte požadovaný čas, aplikaci, úroveň a hledání. Ověřte zobrazený rozsah a všechna tři potvrzení. Samostatná záloha odstraněných záznamů je volitelná, avšak původní soubor po úspěšné změně vždy zůstává pro obnovu. Podporován je log do 64 MiB na lokálním souborovém systému s hardlinky a běžnými unixovými oprávněními. Selektivní čištění zachová neplatné a nadlimitní řádky, neukončený poslední záznam operaci zastaví.

### Recovery / Obnova

- Beside the configured log, each changed operation retains `.hc-clean-<random>/original.log` in a directory with mode `0700`. If chosen, `removed.log` is the separate backup; `manifest.json` identifies the initial snapshot and its byte length. The web result shows the relative recovery path and original snapshot length. No automatic download or merge occurs. From 1.0.14, the retention rules above apply to managed successful operations only.
- Nextcloud writers and rotation do not acquire the application lock. The original may receive writes through handles opened before the change. There is a short publication window where the live path may not exist; a writer can create it. The application never overwrites such a newly created file: if publication is interrupted it tries to restore the original only if the path is free, and retains the original for manual recovery. A process killed during publication can also require manual recovery. Check all retained logs; **do not remove a recovery file before inspecting it, including any bytes beyond the original snapshot length**. Stop all writers/rotation before manual restoration or merging; avoid duplicating retained records. Hardlink restoration may leave two names for the same inode, which blocks further cleaning until reviewed. If rotation changed the inode during the operation, the reported snapshot length may refer to a different file; inspect the full recovery and rotated logs.
- Nextcloud's log directory must be private and unavailable via HTTP. UID/GID and ordinary permission bits are preserved; ACLs, extended attributes and nonlocal filesystems are not supported. Interrupted, modified, and legacy recovery storage can grow; inspect periodically and clean only after safe verification. Test on a disposable instance first. For guaranteed controlled physical rewriting, use the offline procedure after stopping all writers.

- Vedle nastaveného logu zůstává soubor `.hc-clean-<náhodný identifikátor>/original.log` v privátním adresáři s oprávněním `0700`. Volitelný `removed.log` obsahuje smazané řádky; `manifest.json` obsahuje identitu a délku původního snímku. Web vypisuje relativní cestu a velikost snímku. Soubory automaticky nestahuje ani neslučuje. Od 1.0.14 se na spravované úspěšné operace vztahuje výše popsaná retence.
- Zápis a rotace v Nextcloudu nesdílejí aplikační zámek. Původní soubor může dál přijímat zápisy přes již otevřené deskriptory. Během výměny může krátce chybět cesta aktivního logu; pokud zapisovač mezitím vytvoří nový soubor, aplikace jej nepřepíše. Při přerušení se pokusí obnovit původní cestu pouze tehdy, je-li volná, a zachová původní soubor pro ruční obnovu. Ruční obnova může být potřebná i po ukončení procesu během výměny. **Soubor obnovy nemažte před kontrolou celého obsahu, včetně bajtů za délkou původního snímku.** Před ručním obnovením nebo sloučením zastavte všechny zapisovače i rotaci; pozor na duplicity. Po obnově mohou dva názvy ukazovat na stejný inode a další čištění je blokováno do kontroly. Při souběžné rotaci může uváděná délka snímku patřit jinému souboru; prohlédněte celý archiv i rotované logy.
- Adresář logu musí být neveřejný a nepřístupný přes HTTP. Zachovávají se UID/GID a běžné unixové bity oprávnění; ACL, rozšířené atributy a vzdálené souborové systémy nejsou podporovány. Přerušené, změněné a starší soubory obnovy mohou kumulovat místo; pravidelně je kontrolujte a mažte až po bezpečném ověření. Testujte nejdříve na testovací instanci. Pro plně kontrolované fyzické přepsání použijte offline postup po zastavení všech zapisovačů.

## Offline tool / Offline nástroj

Stop **all** processes that might write or rotate the target (web server, cron, OCC, other workers); maintenance mode alone is insufficient. Verify the configured logfile path, that the log is a local regular file, and that the backup destination is a private directory outside the web root. The helper is an operator tool in the source package; it is not a web endpoint. Python 3 is required on the host.

Před použitím zastavte všechny zapisovače i rotaci (web, CRON, OCC a ostatní pracovní procesy); samotný maintenance mode nestačí. Cestu k logu ověřte v konfiguraci Nextcloudu. Archiv ukládejte mimo veřejně dostupné adresáře. Ukázky používají ilustrační cestu, nikoli skutečný produkční soubor.

### Previously exported plans / Dříve exportované plány

The command-line helper still accepts plans exported by older versions. Current web cleanup calls the live API instead of downloading a new plan. / Offline nástroj nadále přijímá plány exportované staršími verzemi. Současný webový formulář volá živé čištění místo stažení plánu.

Use the actual downloaded filename and real host paths / Použijte skutečný název staženého souboru a reálné cesty hostitele:

```sh
python3 docs/tools/clean-log.py /path/to/nextcloud.log --plan ./hc-log-cleanup-plan.json
```

Copy **Apply SHA256**, not the preceding file SHA256. The Apply SHA256 binds the exact file contents to the confirmed plan, including scope and backup choice. Use the same plan and its fresh preview. / Zkopírujte hodnotu **Apply SHA256**, nikoli samotný SHA256 souboru. Otisk váže obsah logu na konkrétní potvrzený plán.

```sh
python3 docs/tools/clean-log.py /path/to/nextcloud.log --plan ./hc-log-cleanup-plan.json --writers-stopped --apply APPLY_SHA256 --backup /private/removed.jsonl.gz
```

If the plan explicitly declines backup, use `--no-backup` (or still choose a new `--backup` file). A plan requesting a backup cannot be applied without it. After verification, resume writers and refresh the web viewer. / Pokud plán výslovně nepožaduje zálohu, lze použít `--no-backup` nebo přesto vytvořit zálohu. Po ověření výsledku spusťte zapisovače a obnovte seznam.

## Manual selectors / Ruční selektory

Preview / Náhled:
```sh
python3 docs/tools/clean-log.py /path/to/nextcloud.log --app hc_stickynotes --level 3
```

Backup is recommended, not required. Copy the SHA256 printed by preview; use the **same filters**. Suggested command with selective archive of removed lines:
```sh
python3 docs/tools/clean-log.py /path/to/nextcloud.log --app hc_stickynotes --level 3 --writers-stopped --apply PREVIEW_SHA256 --backup /private/removed-notes-errors.jsonl.gz
```

Without backup / Bez zálohy: use `--no-backup` instead of `--backup ...`. Do not resume writers until the command exits and you verify the result. The preview hash guards changes to the input, but the operator remains responsible for ensuring writers are stopped; it cannot detect every possible concurrent writer. The replacement preserves Unix owner/group and mode; ACL, file capabilities, extended attributes and nonlocal filesystems are not supported. Use on regular local files with ordinary Unix permissions only. A failed operation may leave a partial backup file; verify archive before relying on it. If the operation succeeds, the removed records are in the chosen gzip archive, if requested.

Selectors: `--all` all valid JSONL entries, `--empty` every byte of the file including malformed or oversized lines, `--levels 0 1 ...` multiple levels, `--level 0..4`, `--app ID`, `--reqid ID`, `--line N` physical line number starting at 1, `--deduplicate` exact duplicate lines (first retained). Filters are ANDed. Malformed, incomplete and oversized records are preserved, even with `--all`, except for explicit `--empty` or the whole-log plan. The full-clear backup preserves every byte. No automatic deletion.

The backup/export buttons in Settings download selected entries or the filtered set; select one row to back up a single record. These files are not uploaded to external services.
