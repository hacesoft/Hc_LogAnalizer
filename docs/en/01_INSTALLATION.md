[Česky](../cz/01_INSTALACE.md) · [Project home](../../README.md)

# Installing Hc LogManager

## 1. Official installation (recommended)

1. Sign in as a Nextcloud administrator. Use Nextcloud **35** with PHP **8.3 or later**.
2. Open **Apps**, install and enable [HC Shared App Core](https://apps.nextcloud.com/apps/hc_shared_app_core), version **0.31.7 or newer** (contract/API v1).
3. Find [Hc LogManager](https://apps.nextcloud.com/apps/hc_hclogmanager), app ID `hc_hclogmanager`, and choose **Download and enable**.
4. Open Hc LogManager in the Nextcloud administrator navigation. No separate database, Docker container or setup script is required.

Nextcloud handles download, signature verification, installation and the application's native database migration. Do not copy raw source ZIPs into custom_apps. If the app is unavailable for your version of Nextcloud, verify the compatibility requirements.

## 2. Server requirements and verification

- File-based JSON logging (`log_type=file`). The path is derived exclusively from the server configuration: `logfile`, or `nextcloud.log` in the configured data directory. No browser-supplied arbitrary file paths are supported.
- Local regular log file readable by Nextcloud. The data directory and any configured log directory must be private and not served over HTTP. Web and cron workers must use the same log, shared data directory, database and permissions.
- Use the Nextcloud **Cron** background-job mode and configure your server to run jobs regularly, normally every five minutes. The statistics job has a minimum interval of 300 seconds; execution may occur later depending on the scheduler.
- Live cleanup additionally requires a local filesystem with hardlinks, conventional Unix permissions, space for recovery files and the ability to replace the log in its directory. It supports logs up to 64 MiB. Read-only viewing and periodic statistics have separate bounded scans.
- Verify that a non-administrator account cannot access the app, that the widget appears for an administrator and that statistics can collect a test record. Test destructive operations only on a disposable instance first.

## 3. Updates and removal

Back up the Nextcloud database, configuration, files and any recovery/backup log directories you need before updating. Prefer application updates through **Apps**; native migrations create or extend the application's own tables. Update Core first if the required version changes. After updating, check the installed version, administrator interface, cron and statistics. The statistics history is not deleted by ordinary log cleanup.

Disabling LogManager is not a request to delete statistics or archived logs. For permanent removal, follow your instance's normal Nextcloud procedures and make an explicit, independently verified decision about data retention.

## 4. Alternative installation

If an official compatible package is provided with a GitHub release, follow the normal Nextcloud manual installation procedure. Do not modify official application files or disable integrity checks. For development on a test instance, consult [development and contributions](DEVELOPMENT.md).

[User guide](USER_GUIDE.md) · [Data and backups](03_DATA.md) · [Development and contributions](DEVELOPMENT.md)
