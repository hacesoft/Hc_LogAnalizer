[Česky](../cz/03_DATA.md) · [Project home](../../README.md)

# Data, backups and recovery

## Global cleanup backup settings

Go to **Settings → Delete log → Global backup settings**. This configuration is shared by all Nextcloud administrators, unlike personal display preferences.

| Setting | Default | Effect |
|---|---|---|
| Back up deleted records by default | Enabled | Preselects a separate backup for cleanup operations |
| Maximum number of backups | 5 | Keeps the newest managed optional backups; range 1–100 |
| Save settings | — | Saves the policy and attempts retention immediately |

Scheduled maintenance plans explicitly select their own action; both backup-only and backup-then-delete share the same managed backup retention. See [scheduled maintenance](USER_GUIDE.md#6-scheduled-maintenance). The per-operation backup radio buttons can override the default. Example: with a limit of five, completing a sixth eligible backup prunes the **oldest** eligible backup, not the new one. Lowering the limit can immediately prune older managed backups. Retention also runs after successful live cleanup and during the background statistics job. Turning off the default does not by itself delete all existing backups.

## Three different kinds of files

| Item | Location and purpose | Lifetime |
|---|---|---|
| Downloaded diagnostic export | Administrator's computer; JSON/TXT/CSV | Managed by the administrator, outside server backup rotation |
| Managed selective backup | `removed.log` in the private operation directory beside the log | Eligible managed backups are pruned to the configured count |
| Recovery snapshot | `original.log` in the private operation directory, with manifest and success marker | Initially retained even without optional backup; eligible unchanged successful snapshots may be removed after at least 24 hours |

Only recognized completed managed operations receive automated retention. Changed originals, interrupted operations and pre-retention legacy recovery directories require manual review and can consume disk space beyond the configured backup limit. The grace period is a precaution, not proof that all external writer handles are closed. **Without a separate backup** does not mean an immediate irreversible removal of every copy. The offline tool's archives are independent of this policy.

The live cleanup API returns the recovery location and snapshot size. For exact procedures and limitations see [cleanup and recovery](../CLEANUP.md). Do not expose recovery directories via HTTP or blindly delete them. The user-facing export is independent of cleanup and is not a full database backup.

## Persistent statistics and personal preferences

The native migrations create application tables in the existing Nextcloud database for daily aggregates, collection state and global maintenance plans with their latest execution results. The migration code in [src/lib/Migration](../../src/lib/Migration/) is authoritative for the database schema. Notes and short event labels are kept with daily counts; cursor and version observations support incremental collection. Ordinary log cleanup preserves this history. The application currently has no separate date-based automated deletion policy for statistics. Back up the database as part of your normal Nextcloud backup.

Display preferences (colors, visible levels, counter display and date/time format) belong to individual administrators and are stored in Nextcloud user configuration. The backup policy is stored in application configuration shared by administrators. Deactivation is not data deletion.

## Privacy and security

Logs, exports and recovery files may contain names, IP addresses, request parameters, tokens or exception internals. Access is restricted to actual Nextcloud administrators; keep all server-side log directories outside web-accessible paths. Apply appropriate server filesystem and backup access controls. Verify/redact exports before sharing; do not attach real logs to public issues. Automatic event recognition stores limited event labels rather than full log message copies, but manual daily notes may still contain sensitive information.

[Statistics](STATISTICS.md) · [Installation](01_INSTALLATION.md) · [Cleanup and recovery](../CLEANUP.md)
