# Hc LogManager – Log management for Nextcloud

**English** · [Česky](README_CZ.md)

Hc LogManager gives Nextcloud administrators a single workspace to inspect file-based JSON logs, find relevant errors, export diagnostics and keep long-term daily statistics, even after the active log is cleaned.

## Features

- **Background jobs:** read-only administrator overview of registered Nextcloud cron jobs, application ownership, recorded start and scheduler state. See [background jobs](docs/en/USER_GUIDE.md#8-cron--background-jobs-since-121).
- **External logging:** optional full individual log forwarding via Syslog RFC5424 and Graylog GELF HTTP(S), severity/application filters, encrypted queue and test. See [external logging](docs/en/USER_GUIDE.md#7-external-logging-since-120).
- **Log viewer:** filters by severity, application, text and time; five colored severity counts, newest-first pagination and complete JSON records with exception details.
- **Selection and export:** selected/on-page and selected/filtered-total balances, contextual Delete, Export and Invert selection actions, JSON/TXT/CSV downloads and JSON clipboard export.
- **Dashboard:** compact administrator-only widget showing the configured log path, size, total readable records, errors and critical entries, all severity counts, skipped entries and last refresh. Open the full log directly.
- **NTFY notifications:** opt-in personal administrator settings, severity selection, private or public server, batched alerts, daily summaries and configurable volume alarms. Only aggregate counts leave Nextcloud. See [NTFY setup and operation](docs/en/NTFY.md).
- **Nextcloud notifications:** optional native bell messages with independent filters, batching, daily reports, alarms and test. No external server required. See the [notification guide](docs/en/NTFY.md#native-nextcloud-notifications-since-1024).
- **Daily statistics:** persistent UTC history, stacked chart and daily table, per-day administrator notes and automatically detected upgrade/maintenance events. Observed changes in installed versions are distinguished from events recorded in the log.
- **Cleanup and backup:** explicitly confirmed experimental live cleanup by selection, severity, filters or entire log. Global backup preference and adjustable maximum number of managed backups (1–100, default 5); the oldest managed optional backup is pruned automatically. An independent recovery snapshot protects against concurrent writers.
- **Maintenance plans:** multiple independent administrator-managed daily or weekly plans by severity, with backup only, delete only or backup then delete. See [scheduled maintenance](docs/en/USER_GUIDE.md#6-scheduled-maintenance).
- **Personal workspace:** retractable filter drawer, individual severity colors and visibility, optional counters, configurable date and time format, local time or UTC, and multilingual interface (11 languages).

**Important:** live cleanup is experimental. Nextcloud's writers do not share the application's lock. A separate removed-record backup is optional, but the original recovery snapshot is initially retained even without one. For strictly controlled physical rewriting, stop all writers and use the offline tool. See [cleanup and recovery](docs/CLEANUP.md) before deleting logs.

## Screenshots

![Log viewer, daily statistics and Dashboard widget — illustrative data](https://raw.githubusercontent.com/hacesoft/Hc_LogAnalizer/main/screenshot/01.png)

Log viewer, daily statistics and Dashboard widget — illustrative data.

## Getting started

Install **HC Shared App Core** 0.31.7 or newer and enable it. Install Hc LogManager from [Nextcloud Apps](https://apps.nextcloud.com/apps/hc_hclogmanager) as an administrator. The application requires Nextcloud 35, PHP 8.3+ and a local file-based JSON log. Enable regular Nextcloud background jobs for historical statistics. No separate database server or Docker container is required.

See [installation and requirements](docs/en/01_INSTALLATION.md) for official installation, updates and advanced deployment.

## Documentation

| Guide | Purpose |
|---|---|
| [Installation and requirements](docs/en/01_INSTALLATION.md) | Official installation, Core, updates and development installation |
| [HC Shared App Core](docs/en/02_CORE.md) | Dependency and personal interface preferences |
| [User guide](docs/en/USER_GUIDE.md) | Filters, selection, exports, dashboard and cleanup workflow |
| [Statistics](docs/en/STATISTICS.md) | Daily history, automatic events, notes, collection and limitations |
| [NTFY notifications](docs/en/NTFY.md) | Setup, batching, daily reports and alarms |
| [Backups and data](docs/en/03_DATA.md) | Global backup policy, recovery, storage and privacy |
| [Cleanup and recovery](docs/CLEANUP.md) | Detailed live/offline safety procedures (EN/CZ) |
| [Development and contributions](docs/en/DEVELOPMENT.md) | Source layout, local testing and reporting issues |
| [API reference](docs/en/API.md) | Administrator endpoints and response conventions |

## Project

[Nextcloud App Store](https://apps.nextcloud.com/apps/hc_hclogmanager) · [Changelog](CHANGELOG.en.md) · [Report an issue](https://github.com/hacesoft/Hc_LogAnalizer/issues) · [License (AGPL-3.0-or-later)](LICENSE)

Hc LogManager is a HaCeSOFT application. The stable app ID is `hc_hclogmanager`; the GitHub repository name does not change it.
