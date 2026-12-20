[Česky](../cz/STATISTIKY.md) · [User guide](USER_GUIDE.md)

# Daily statistics

Open **Statistics** in the left drawer; opening it also attempts a collection. Select the From/To dates (UTC), then Apply/refresh. The chart stacks all five severity categories by day and the table lists their counts, total, daily note and detected events. The default range is the last 30 UTC days; an individual query may span at most 366 days between the two dates. The range is independent of the live log filters and personal severity visibility.

## Collection and persistent history

- The first collection starts with readable entries actually present in the configured active log. It does not recreate records deleted before collection.
- Nextcloud's native background job attempts collection no more often than every five minutes. **Collect log now** processes a bounded batch (up to 64 MiB from the current cursor per scan); large logs can require multiple collections. The status shows the last update, skipped records and any remaining bytes.
- Counts are grouped by the timestamp's UTC calendar day, for valid levels 0 through 4. They represent recorded log entries, not unique incidents or the number of people affected. A message on Warning/Error may be counted repeatedly if the server records it repeatedly.
- The application stores aggregate counts, short recognized event labels, observed software versions, notes and collection state in Nextcloud's existing database. It does not store a second complete copy of raw log entries in that database.
- Before a supported live cleanup, the collector saves the original snapshot and the replacement-file cursor transactionally. A failed checkpoint prevents the replacement. Retained rows are not counted again merely because the application relocated them. Late writes in known recovery files can also be scanned.
- Current log counts and historical daily totals deliberately differ after cleanup. The widget and filter counts only describe the active file; the history retains already collected counts.

## Notes and automatic events

Select the note action beside a day, enter up to 2,000 characters, and save. An empty saved note clears the manual text for that day; it does not change counts or automatic events. All administrators share this daily note. Use it for maintenance, upgrades, incident explanations or configuration changes. Do not enter credentials or sensitive personal information.

The collector recognizes specific structured log patterns for application updates, core upgrade starts and maintenance mode messages. Separately, it compares observed Nextcloud and enabled-app installed versions between collections. An observed-version event is attributed to the UTC day when the difference was detected; it is not proof of the exact time the update occurred. The first collection establishes the initial version baseline. Event recognition is intentionally conservative and may miss updates if messages are absent or have a different format. Automatic labels indicate observations, not proof that an update caused an error spike.

## Understand gaps

A missing day before collection began is not proof of zero errors. A historic gap warning indicates that the log may have been replaced, truncated or rotated before collection could account for it. Deleted/unavailable rotations, malformed entries, unsupported timestamps, oversized records and external or offline modifications can leave gaps or cause counts to differ. The database is not a forensic audit trail and it cannot guarantee recovery of permanently removed data. Review warnings, keep appropriate backups, and collect before planned maintenance or any independent log clearing.

For persistent retention and filesystem recovery see [data and backups](03_DATA.md) and [cleanup and recovery](../CLEANUP.md).
