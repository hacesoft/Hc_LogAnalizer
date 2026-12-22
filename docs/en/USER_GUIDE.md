[Česky](../cz/UZIVATELSKA_PRIRUCKA.md) · [Project home](../../README.md)

# Administrator user guide

## 1. Find a record

Open Hc LogManager from the Nextcloud administrator navigation. The list shows newest records first. Open the retractable left drawer using its blue side handle.

- Filter by severity, application ID, search text, HaCeSOFT apps and time.
- **HaCeSOFT only** matches IDs starting with `hc_` in the logged app field, application request path, and structured exception source files, including stack frames and previous exceptions. Filtering by a specific HaCeSOFT ID uses the same association. For example, an error logged under `index` is included when its structured exception references that app. The original ID remains visible, with related IDs shown below it. An association is not proof of sole responsibility. Mere mentions in message text, arguments or URL parameters do not qualify. Records without such evidence cannot be automatically attributed.
- **Errors and critical records** selects severities 3 and 4 together, even if a personal display preference hides one of them. Preferences remain unchanged. Other filters still apply, including for filtered exports and cleanup.
- Quick time options include today, yesterday, the last hour, 2 hours, 24 hours, 7 days, 30 days and all time. Today/yesterday follow the browser's local day; manual dates use UTC. Pagination and export retain the applied timestamp interval until an explicit refresh.
- The colored severity buttons show counts in the applied range with the other filters respected. Select a severity to apply it or Total for all enabled levels.
- The information line reports the current page size, log size, skipped incomplete/unreadable records and selected counts for the page and filtered set. Filtered totals may be unavailable until scanning finishes.
- Click **Open** on an entry to inspect its complete JSON, including exceptions and stack traces. Continue via **Older records**; sparse filters may require further bounded scans.

| Log level | Meaning |
|---|---|
| 0 – Debug | Detailed diagnostic activity |
| 1 – Info | Informational events |
| 2 – Warning | Potential problems |
| 3 – Error | Errors |
| 4 – Fatal | Critical failures |

## 2. Select and export

Mark checkboxes next to the required records. The header checkbox selects the current page, not every record matching a filter. The context buttons appear beside the severity filters when items are marked: **Delete** opens the preselected cleanup dialog, **Export** downloads marked entries, and **Invert selection** reverses the selection on the current page. Selection resets on page changes or refresh.

In **Settings → Backup and export**, choose JSON, TXT or CSV and export the marked rows or the full applied filter. For an individual backup select one record and export it. JSON preserves full diagnostic structure; CSV neutralizes spreadsheet formulas and includes complete records. The download stays on the administrator's computer. Filtered export is bounded to 16 MiB compact records, 10,000 entries and 250 pages; narrow the filter if necessary. Always inspect the content before sharing it.

## 3. Display and dashboard

In **Settings → Display**, enable/disable levels for the personal viewer and exports, set custom colors via picker or HEX, decide between colored rows and indicators, and toggle severity counts. These settings are personal, not server logging configuration. The last tab is **About**.

**Date and time format** in the same tab controls the Time column. The default `DD.MM.YYYY HH:mm:ss` uses browser-local time including daylight saving; UTC is also selectable. Enter a custom mask (up to 64 characters) or choose a suggested example and check the live preview:

| Mask | UTC example |
|---|---|
| `DD.MM.YYYY HH:mm:ss` | 15.01.2025 12:34:56 |
| `YYYY-MM-DD HH:mm:ss` | 2025-01-15 12:34:56 |
| `HH:mm:ss` | 12:34:56 |
| `YYYY-MM-DD HH:mm:ss.SSS Z` | 2025-01-15 12:34:56.123 +00:00 |
| `ISO` | Original log timestamp without conversion |

Tokens: `YYYY`/`YY` year, `MM` month, `DD` day, `HH` hours (24h), `mm` minutes, `ss` seconds, `SSS` milliseconds, `Z` offset. Separators may be spaces, dots, commas, colons, hyphens, underscores, slashes, parentheses and T. Invalid masks cannot be saved. Invalid or ambiguous timestamps retain their original value. Hover over the cell to see the original timestamp. Record details, exports, filters, UTC daily statistics, cleanup and NTFY scheduling are unaffected. Each administrator has a separate preference; Restore defaults resets the mask and zone too.

For the compact Dashboard widget, use the Nextcloud Dashboard customization menu and add **Hc LogManager** as administrator. It displays the configured path, file size, counts and skipped records, with Refresh and Open log buttons. It performs a bounded read-only count when opened/refreshed, not ongoing periodic scans or deletion. Select **Errors and critical records** to open the app in a new browser tab filtered to those two levels across the available log. The widget shows current log contents; [historical statistics](STATISTICS.md) are a separate database-backed view.

## 4. Statistics and notes

Open the left drawer → **Statistics**. Consult the [statistics guide](STATISTICS.md) for historical counts, actual logged events versus observed version changes and missing data.

## 5. Confirmed cleanup

Use **Settings → Delete log** or the Delete contextual action. Choose one scope: selected levels across the active log, marked entries on the current page, all entries matching the applied filters, or entire log including unreadable records. Check the estimated scope and global backup policy. Select whether this specific operation creates a separate backup, review all three confirmations and submit only when certain.

Cleaning is experimental and can race external writers. An original recovery file is retained even without the optional removed-entry backup; check the result and recovery path. Do not retry blindly after an interrupted operation. For details of backup retention, limits and recovery read [data and backups](03_DATA.md) and [cleanup and recovery](../CLEANUP.md). The offline workflow requires all writers to be stopped.

## 6. Scheduled maintenance

Open **Settings → Maintenance plans → Add plan**. The plans are global to the Nextcloud installation, visible to and editable by actual Nextcloud administrators. They are not per-account display preferences. An installation or upgrade creates no enabled plans.

1. Choose a descriptive name and one or more severity levels (Debug, Info, Warning, Error, Fatal).
2. Choose the action: **Backup only** copies matching complete records without changing the active log; **Delete only** removes matching records without a separate removed-record backup; **Backup then delete** creates the selective backup before publishing the replacement log. No records are deleted if the required backup cannot be prepared successfully.
3. Choose daily or weekly frequency, a weekday for weekly schedules, the time and IANA time zone (for example `Europe/Prague` or `UTC`). The browser suggests its own time zone for new plans.
4. Enable the plan. If it deletes records, explicitly acknowledge the automatic deletion scope and backup choice. Saving changes only the configuration; it does not immediately execute the plan.
5. The plan card shows its status, next run, last result, counts and any relative backup/recovery paths. Refresh to see the current server state. Edit to pause, resume or change a plan; removing a plan does not remove any log data or backups.

For example, configure an Info-only plan for Sunday at 03:00 with Backup then delete, while a second plan backs up Error and Fatal records on Friday at 19:00 without removing them. Up to 20 plans are supported, and their selected severity levels may overlap. Use different times if a particular ordering matters. Plans due at the same instant are processed in the order backup only, backup then delete, delete only; only one due plan is handled in a cron execution. With overlapping schedules the later plan sees the log as it exists at its actual execution time.

**Scope and timing.** Each plan applies to the selected levels in the entire active log at execution, across all apps and ages, independent of the currently displayed filters. Unreadable records are preserved; an incomplete last record aborts the operation. Backup-only runs copy all matching entries still present; they are not incremental, so successive backups can repeat entries. No empty backup file is retained when nothing matches. The same 64 MiB snapshot limit as live cleanup applies. In a regular Nextcloud cron setup the maintenance job checks plans with a minimum interval of one minute; the actual background-job cadence and server load determine execution time. It does not depend on an open browser. If a scheduled time was missed, a due plan is executed once on a later cron run and then scheduled for its next future slot, not once for every missed occurrence. Saving an enabled plan schedules its first future slot. Local daylight-saving gaps shift forward; a repeated local hour is not scheduled twice.

**Safety and retention.** Executions are serialized with manual cleanup and statistics collection. Each run is reserved in the database before touching the files. If a run fails, is interrupted or requires review, the plan pauses; resolve the problem and explicitly enable it again. A crash after reservation is treated as an interrupted run and is not automatically repeated. If the application lock is busy before reservation, the plan remains due. Live deletion remains experimental because external log writers need not honor its lock. Original recovery snapshots protect concurrent writes; examine recovery paths and [cleanup and recovery](../CLEANUP.md) before further deletion. All scheduled backups count towards the same global backup retention setting as manual backups. Delete-only still retains the original recovery snapshot initially. Daily history and aggregate notification counters are preserved by the same collection/replacement mechanism as manual cleanup. See [data and backups](03_DATA.md) for retention and privacy.

## 7. Troubleshooting

- Missing navigation/widget: sign in as an actual Nextcloud administrator; check that app and Core are enabled and compatible.
- File not available: verify the configured path, logging type and file permissions on the server. Do not expose the directory over HTTP.
- Empty or incomplete results: reset filters, check permitted levels, review skipped/partial scan messages and continue to older entries.
- Statistics delayed: check Cron, use **Collect log now** and review the collection or gap status.
- Cleanup conflict: preserve the recovery files; verify that no writer replaced the path. Review the [recovery procedure](../CLEANUP.md).

[Installation](01_INSTALLATION.md) · [Data and backups](03_DATA.md)

On desktop, the Delete log tab groups the scope and backup settings side by side, with the three required confirmations and Delete button below. Level checkboxes appear only when that scope is selected; on narrow displays the groups stack vertically.

## NTFY notifications

Settings → NTFY notifications provides opt-in personal administrator profiles, testing, batching, daily summaries and volume alarms. See the [complete NTFY guide](NTFY.md).

**Settings → Nextcloud notifications** offers the same scheduling, severity selection and alarms independently, directly in your Nextcloud bell. No external server or token is needed. See [native notifications](NTFY.md#native-nextcloud-notifications-since-1024).
