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

## 7. External logging (since 1.2.0)

In contrast to NTFY and native notifications, external logging forwards **complete individual JSON records**, including any exception, trace and other original fields. Such records may contain personal data, IP addresses, file paths and credentials. Use only a trusted, access-controlled receiver, preferably encrypted transport; configure retention and access on that receiver as well. This global administrator setting is disabled on installation and upgrade.

1. Open Settings → External logging. Choose a protocol, destination and source name (for example `Nextcloud`).
2. Select all five severities or individual levels. Optionally enter comma-separated exact original app IDs; leave empty for all applications. Identical records are forwarded individually. There is no notification batching or duplicate suppression. The five Nextcloud levels map to syslog debug (7), informational (6), warning (4), error (3) and critical (2).
3. Save the destination while forwarding is off and send a test. It contains synthetic data only. Check it in the external system; a successful socket write alone does not establish receipt.
4. Enable forwarding and confirm the explicit authorization. Existing log entries are not replayed on initial enable; statistics collection must first catch up to the current complete log. After enabling, every newly read matching line is queued, including lines captured during application-managed cleanup. Nextcloud cron must be configured and running; transfer time depends on its actual schedule and backlog.

### Graylog input examples

- **Syslog UDP**, RFC5424, IPv4: create a Syslog UDP input on a reachable Graylog host and listening port (for example `graylog.example.org:1514`). Choose Syslog RFC5424 – UDP (IPv4), set host and port separately, pick a facility such as local0 (16) and save. The original JSON is the syslog message body. The input must be reachable over UDP. UDP is unencrypted and best effort; a sent packet can be lost, fragmented or truncated by the receiver.
- **Syslog TCP/TLS**: choose a matching Syslog TCP input; octet-counted frames preserve the complete JSON message. TLS requires a certificate trusted by the Nextcloud host and matching the hostname. TCP without TLS is unencrypted; neither TCP nor TLS provides an application receipt.
- **GELF HTTP(S)**: create a GELF HTTP input; configure e.g. `https://graylog.example.org/gelf` (include the actual port or reverse-proxy path). Explicitly allow a private-network HTTP destination if necessary. Plain HTTP requires separate opt-in and cannot carry a secret header. Optional authorization requires HTTPS; set the header name (Authorization or X-…) and value expected by the receiving input. Certificate checks stay enabled and redirects are not followed. Original JSON is in `full_message`, with a short summary and separate severity, original application and other selected fields. An HTTP 2xx indicates acceptance by the endpoint, not guaranteed final indexing.

### Queue, retries and limits

A dedicated persistent database queue stores encrypted complete records before the shared collection cursor advances. It holds up to 50,000 records or 128 MiB of encrypted payload. When full, matching records remain in the original file until the queue can accept them; statistics, notifications and application-managed cleaning may therefore be delayed. External rotation, deletion or truncation can prevent collection and may cause a gap. Invalid or over-1-MiB lines are counted as skipped. An RFC5424 UDP datagram larger than 65,000 bytes is retained rather than shortened. A receiver may enforce a smaller size. For these cases switch to TCP/TLS or GELF.

The worker makes bounded attempts and backs off from one minute to at most one hour after failures. Status reports pending entries, queued bytes, transferred entries, skipped/discarded entries, last transfer, next retry and collection gaps. Socket writes and HTTP acceptances are not proof of final indexing. Network ambiguity or a crash between transfer and database confirmation may cause retries and duplicates; this is not exactly-once delivery. Each queued event has a stable event ID. The queue survives server restarts. Disabling forwarding pauses delivery, and new entries while disabled are not captured. To change the receiver, first disable forwarding. If records are pending, either re-enable the old receiver and let the queue drain, explicitly authorize moving pending records to the new destination while disabled, or explicitly discard the queue. Discarding does not remove source log records, and discarded copies are not replayed automatically. Save and enable again after checking the new destination.

The test button is rate-limited to one test per 30 seconds; it does not transmit existing log records. Secrets are not shown after saving. NTFY and native notifications remain independent and never include raw log details.

## 8. Cron / background jobs (since 1.2.1)

Open **Cron / background jobs** in the left menu. This read-only overview displays the Nextcloud background-job registry, not the operating system's crontab, Docker jobs or every past execution. It does not create job instances, start, reschedule, unlock or delete jobs. All rows, including jobs whose classes or applications cannot be resolved, are available in pages of 100.

Since version 1.2.2, the dialog uses almost the entire window. Long names wrap and column headers remain visible when scrolling. Drag the vertical divider in a column header to resize that column; touch and arrow keys also work (Shift for a larger step). Scroll horizontally on smaller displays. **Reset column widths** restores automatic sizing. Manual widths survive reopening the overview until the page is reloaded.

- The header shows the configured scheduling mode (Cron, AJAX or Webcron), the most recent scheduler activity recorded by Nextcloud, and the number of registered jobs matching the filters.
- Each row displays the original PHP class, exact numeric ID (preserved as text), associated app name and ID when identifiable, its enabled/disabled state, most recent recorded start, scheduler timestamp, reservation timestamp and recorded duration in seconds.
- Search for a class fragment or an exact numeric ID. Filter by application namespace and by jobs with no recorded start, a recorded start, or a reservation. Sort by class, start, reservation, duration or ID in either direction. Refresh to see the current registry; rows may change while paging because Nextcloud is active.
- Application ownership is inferred from installed app namespace metadata; core classes are identified separately. Unmapped classes may indicate a removed app or an atypical namespace, but the label is not proof of a fault. Job arguments are deliberately not selected or exposed, since they may contain private data.
- The timestamps and duration are the values currently recorded in the native registry. A recorded start does not prove a successful completion; zero means no recorded start. Scheduler timestamps can be in the future (Nextcloud may postpone the next check); a nonzero reservation is not proof that the process is still running. A duration is the last stored value, not a live timer. Dates use the administrator's personal display mask and time zone.

The overview is independent of the file log and remains available if it is missing. It does not build a new historical execution archive or derive the next execution time from assumptions about job intervals.
