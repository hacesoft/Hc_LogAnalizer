# Changelog

## 1.2.2 — 2026-12-23

- Full-window Cron overview with readable application and class names, wrapping, sticky column headings and table scrolling.
- Adjustable column widths using a mouse, touch or keyboard, responsive automatic sizing and reset to defaults.
- Updated all 11 translations, public user guides and regression tests.

## 1.2.1 — 2026-12-23

- Administrator-only Cron / background jobs overview of every registered Nextcloud job, including unresolved classes, with application ownership, exact job IDs, recorded start, scheduler timestamp, reservation and duration.
- Search, application/state filters, sorting, pagination and scheduler activity; read-only, without instantiating or modifying jobs or exposing their arguments.
- Localized interface and English/Czech documentation.

## 1.2.0 — 2026-12-23

- Optional external logging to Graylog and other receivers via Syslog RFC5424 (UDP/IPv4, TCP, TLS) or GELF HTTP(S), with complete individual JSON records, severity and application filters, and synthetic test.
- Persistent encrypted queue, bounded retry, backpressure and transfer status; explicit administrator authorization, no duplicate suppression or automatic historical replay.
- Updated multilingual settings and English/Czech documentation, with receiver setup and transport limitations.

## 1.1.0 — 2026-12-22

- Optional NTFY notifications: public or private server, topic, optional access token, selectable log levels and a test message.
- Native Nextcloud bell notifications with independent personal settings and testing; no external server or token needed.
- Both channels support batching with configurable waiting times, daily summaries at a chosen time, threshold alarms for unusual log volume, and retries. Messages contain only aggregate counts, never individual log records or sensitive details.
- Multiple daily or weekly automatic maintenance plans by severity: backup, delete, or backup followed by deletion.
- Improved HaCeSOFT application filtering, direct access to errors and critical entries from the Dashboard widget, and updated Czech and English documentation.

## 1.0.24 — 22 December 2026
- Optional native Nextcloud bell notifications with independent per-administrator severity filters, batching, daily summaries, alarms, test, delivery state and retries. Existing NTFY profiles are preserved. Aggregate counts only; no raw log contents.

## 1.0.23 — 21 December 2026
- Global daily and weekly severity plans: backup only, delete only or backup then delete. Enable/disable, local time zone and next/last run status. No automatically enabled plans on upgrade.
- Durable pre-run reservation, safe pause on failure or interruption, shared retention, preserved history and user documentation.

## 1.0.22 — 21 December 2026
- HaCeSOFT-only and individual HaCeSOFT ID filters also match related apps inferred from request paths and structured exception traces. The original log ID is preserved.
- Clicking the Dashboard error/critical tile opens the combined severity filter, also available in the filter menu.

## 1.0.21 — 21 December 2026
- Updated Czech and English user, administrator and contributor documentation. Added public-documentation checks and a neutral date/time preview example. Application behavior is unchanged.

## 1.0.20 — 21 December 2026
- Readable browser-local log timestamps, per-administrator format mask, UTC, original ISO, live preview and unchanged source timestamps in details and exports. Existing preferences remain compatible without a migration.

## 1.0.19 — 21 December 2026
- Fixed a fatal template localization error in the NTFY percentage increase label that could prevent the application from starting. Added a full-template formatting regression test for all eleven languages. Invalid API responses now report a localized error and HTTP status rather than a JSON parser exception.
- No database or notification logic changes.

## 1.0.18 — 21 December 2026
- Opt-in personal NTFY notifications with severity selection, public/private server, topic, encrypted token, test, quiet-time and maximum-wait batching, daily reports and a configurable reference/percentage/minimum alarm. Aggregate counts only, persistent queue and retry.
- Existing statistics transaction now maintains monotonic counters; no database schema changes. Eleven languages and complete Czech/English documentation.

## 1.0.17 — 2026-12-20
- Reorganized the Delete log settings tab into two columns on desktop: scope on the left, per-operation backup and global backup policy on the right, and all three safety confirmations with the delete button below. Level choices are shown only for the corresponding scope. On narrow displays controls remain accessible in one column. No changes to the cleanup API or backup policy.
- Updated the illustrative screenshot of the log viewer, daily statistics and Dashboard.

## 1.0.16 — 2026-12-20
- Added an illustrative screenshot showing the log viewer, daily statistics and Dashboard.

## 1.0.15 — 2026-12-20
- Restructured the English and Czech public documentation: installation, Core, user guide, statistics, data and recovery, administrator API and contributor documentation. Clarified backup rotation versus recovery snapshot retention and automatic observation versus log events.
- Added confirmed GitHub homepage, issue tracker, repository and documentation links, author homepage and consistent App Store descriptions in 11 languages. Retained the existing app ID, license, dependencies and migration.
- Added automated source and documentation link checks.

## 1.0.14 — 2026-12-20
- Persistent daily UTC statistics with native Nextcloud database migrations, five severity counters, daily notes and detected upgrade/maintenance events, and observed installed-version changes. A five-minute minimum cron interval and manual collection import newly appended records.
- Transactional checkpoints are saved before live cleanup, with retained records excluded from re-counting and late recovery writes collected later. A visible gap warning marks detected external replacement/truncation when counts may be incomplete.
- Global backup defaults (on by default) and configurable maximum managed backups (5 by default, 1–100). The oldest removed-record backup is pruned automatically; successful unchanged recovery snapshots are eligible for removal after 24 hours. Interrupted/changed/legacy recovery files remain protected.
- Eleven translated catalogs; existing widget and quick actions unchanged.

## 1.0.13 — 2026-12-20
- Contextual quick actions beside the severity counts: Delete opens the existing confirmation with marked rows preselected, Export downloads marked rows in the selected format, and Invert selection reverses checkboxes on the current page. Buttons appear when rows are selected; on narrow workspaces they wrap below the counts.

## 1.0.12 — 2026-12-20
- Compact dashboard widget with a plain, selectable log path, tighter severity rows, explicit host height constraint without scrollbars and an Open log button that opens the application in a new tab. Statistics and permissions unchanged.

## 1.0.11 — 2026-12-20
- Administrator-only Nextcloud Dashboard widget: configured log file path as a tree, snapshot size, total readable entries, errors plus critical entries, five severity counts, skipped records and last refresh. Reuses bounded read-only counting, starts on widget mount and supports manual refresh; no periodic scan or cleanup actions.

## 1.0.10 — 2026-12-20
- Show a live selected/on-page and selected/filtered-total balance in the existing information line. Use the completed count snapshot and preserve page-local selection and all cleanup/export scopes.

## 1.0.9 — 2026-12-20
- Delete marked records using physical row identity and digest, or all records under the active application, severity, date/time and text filters. Retain level and entire-log scopes.
- Harden experimental live cleanup: private recovery directory with snapshot manifest, original file retained, no overwrite of a concurrently created active log; abort stale or incomplete selections. Preserve ordinary Unix permissions and preserve oversized/malformed rows during selective cleanup.
- Refresh list and counts and report explicit outcome/recovery location. Live concurrent writer/rotation behavior still requires isolated native testing.

## 1.0.8 — 2026-12-18
- Experimental administrator-only live cleanup API for selected levels or entire log. Optional removed-record backup; mandatory recovery inode retained on disk. Concurrent writes may remain in recovery. Limit 64 MiB, rejects incomplete or oversized lines.

## 1.0.7 — 2026-12-18
- Time range on a separate centered line above severity cards; one- and two-hour presets first. Offline cleanup remains unchanged.

## 1.0.6 — 2026-12-18
- Filter-aware severity counts, exact range display, last one and two hours. Offline cleanup unchanged.

## 1.0.5 — 2026-12-18
- Immediate time presets in the filter drawer: today, yesterday, last 24 hours, last 7 days, last 30 days and all time. Calendar days use the browser timezone, including DST.
- Exact timestamp bounds are validated server-side and remain unchanged during pagination, severity quick filtering and export. Manual UTC dates remain supported; choosing a preset clears them.

## 1.0.4 — 2026-12-18
- Centered compact severity quick filters with a whole-log total and all-enabled-levels button. Other applied filters are preserved.
- Settings now contains Display, Backup and export, Delete log, and the shared About card as its last tab. Export status is visible inside Settings.
- Confirmed offline cleanup plans for one or more severity groups or complete clearing including unreadable records. Three explicit acknowledgements, backup selection and reset of confirmations when scope or backup changes.
- Offline helper validates plans, binds the apply checksum to the log and exact plan, and optionally writes a verified-by-operator gzip backup. No live-log rewriting or new service.

## 1.0.3 — 2026-12-18
- Fully retractable left overlay menu with a side handle, close control and persistent Settings and About entries.
- Separate shared-Core Settings dialog with individual color picker, editable hex code, contrasting preview and optional level counts; existing personal settings are preserved.
- Exact counts of readable records per level across a fixed-size log snapshot, scanned in bounded blocks; show skipped lines and never present partial totals as final. Counts double as quick level filters.
- Refresh clears outdated records and selection, explicitly displays empty results, and continues past oversized lines using a resumable cursor.

## 1.0.2 — 2026-12-18
- Full-width, full-height workspace with a collapsible, independently scrolling left menu, including filters, export, backup, cleanup, settings and About.
- Personal account settings for five visible severity levels, custom colors and full-row or accent-only coloring; validated Nextcloud user preferences without a separate schema.
- Sparse filters automatically continue through older log blocks; explicit messages distinguish no matches from a bounded partial scan.
- Filtered export uses the applied criteria, and a single record is backed up by selecting that record in the list and exporting from the left menu.
- All new UI strings localized in all eleven supported languages.

## 1.0.1 — 2026-12-18
- Standard HaCeSOFT Docker installer with automatic web/cron selection, 18-step progress, code backup, checksums and rollback.
- Safe targeted app install/update; no global Nextcloud upgrade, maintenance mode changes, or log changes.
- Automatic container selection for non-destructive deactivation.

## 1.0.0 — 2026-12-18
- Initial administrator-only log viewer, severity/application/date/text filters and full record details.
- Selected and filtered JSON/TXT/CSV exports, individual JSON backup, clipboard.
- Standalone offline cleanup helper with preview, explicit stopped-writers confirmation and optional selective archive.
- Shared App Core integration. No database or live log rewriting.
