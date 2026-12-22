[Česky](../cz/NTFY.md) · [User guide](USER_GUIDE.md)

# NTFY notifications

Open **Settings → NTFY notifications**. Notifications are opt-in after installation and upgrade. Each actual Nextcloud administrator has a separate destination, selected severities, timing, persistent queue and alarm. Ordinary users cannot access the API. Log viewer filters and display preferences do not influence notification levels.

## Configuration

1. Choose public **ntfy.sh** or your own server. Enter the base URL without a topic, e.g. `https://ntfy.example.org`; a reverse proxy subpath is supported.
2. Enter the topic that you subscribe to in the NTFY client. Use 1–64 letters, digits, underscores or hyphens; avoid any sensitive identifier in the topic.
3. For protected topics, enter an access token authorized to publish to the topic. Public unprotected topics generally do not require a token. Authentication alone does not make an unprotected topic private. Tokens are encrypted using Nextcloud and never returned to the UI. Leaving the field blank retains the saved token for the same destination only. Changing the server/topic clears the previous token unless a new one is provided. Tokens require HTTPS. You can explicitly remove a token.
4. Choose all severities or individual Debug, Info, Warning, Error and Fatal levels. The default is Warning, Error and Fatal.
5. Set the mode, timing and optional alarm. Save and click **Send test notification**. The test uses fixed synthetic text, does not read logs or alter the queue, works while automatic monitoring is off, and can be attempted once every 30 seconds. Success means server acceptance (HTTP 2xx), not confirmation on your phone.
6. Enable automatic notifications and save. Activation requires a complete statistics collection. If the log is large or incomplete, allow the statistics collection to finish first. Changes to settings start a new monitoring period and discard the previous configuration's pending counts, preventing accidental delivery to a different topic. An unchanged save retains state. Disabling clears pending notifications; re-enabling does not replay old entries.

## Batching

**Batched notifications** delay sending until one of two conditions is met:

- **Quiet time** (0–1440 minutes, default 5): every newly observed selected entry restarts this timeout. Zero permits delivery at the next job run.
- **Maximum wait** (1–1440 minutes, default 15): fixed deadline from the first observed entry; must be at least as long as quiet time. Continued arrivals never extend this deadline.

Example: first error at 10:00, additional errors at 10:03, 10:06, 10:09. With a five-minute quiet time and 15-minute maximum, a batch becomes eligible at 10:14, or by 10:15 even with continuous arrivals. Actual delivery depends on cron; timing starts at observation rather than the entry's original timestamp.

## Daily reporting and alarm

**Daily report** sends a single total and selected severity counts, including zeros. **Batches and daily report** also reports the complete daily total including earlier batches. A daily report or alarm covers the still-pending counts in its current reporting window without sending those again as a separate batch.

Set a local time and IANA zone, for example 20:00 and `Europe/Prague`. The first reporting window begins on activation, and subsequent windows run from one closure to the next scheduled report. Local calendar days respect daylight-saving changes; nonexistent local times are normalized by PHP. After downtime or failed delivery, accumulated counts are combined, rather than replaying many missed daily reports. Windows use the time when accumulated counts are **observed by the job**, not strict event timestamps.

Enable the optional alarm in any mode. Enter the normal daily number of selected-severity entries, percentage increase and absolute minimum. The normal count is a manually configured reference, not a moving average.

```text
threshold = max(minimum, ceil(normal × (1 + increase / 100)))
if normal is zero: threshold = minimum
```

| Normal | Increase | Minimum | Alarm at |
|---:|---:|---:|---:|
| 0 | 100% | 1 | 1 |
| 0 | 100% | 5 | 5 |
| 30 | 100% | 5 | 60 |
| 100 | 50% | 5 | 150 |

On reaching the threshold, the next job run sends a high-priority alarm without waiting for quiet time or the scheduled report. A successfully delivered alarm is sent at most once per reporting window. By default it replaces that window's regular daily report; enable **Also send the daily report after an alarm** to keep it. Batch mode continues to group subsequent new entries normally. Failed delivery is subject to the same retry interval, including alarms.

## Privacy and security

The outgoing JSON has a fixed translated Nextcloud title, severity icons, only total and selected severity counts, and fixed tags/priority. A test contains fixed text only. No raw log messages, exceptions, stack traces, usernames, IP addresses from logs, app names, request IDs, file paths, notes, Nextcloud URL or hostname are included. The configured topic is required by NTFY. The publish token is sent only in the HTTPS Authorization header. Priorities: alarm/fatal 5, error 4, warning 3, debug/info 2; daily report and test 3.

Public servers may store notifications and see network metadata. Anyone who knows an unprotected topic may subscribe; use a random hard-to-guess or protected topic. Counts and notification timing can themselves reveal aspects of system activity. Use your own secured server for greater privacy. Local addresses require explicit opt-in in the private profile; global Nextcloud local-address policy is not changed. Local HTTP without a token is possible when opted in, but is not confidential. Prefer HTTPS with a trusted certificate. Redirects are disabled and TLS validation remains enabled.

## Operation

- The native Nextcloud timed job (`SendNotifications`) has a minimum interval of 60 seconds; actual execution depends on the cron scheduler (e.g. five minutes), queue and workload. This is not a real-time log event hook.
- Only five monotonically increasing counters from the existing statistics transaction are used. Disabled profiles do not trigger additional collection or delivery. Enabling does not replay previous entries. On cursor loss an uncertain increment is skipped and a local gap warning shown. Incomplete collection or downtime can delay delivery.
- On failure, counts persist with retry delays of 5, 10, 20, 40 and at most 60 minutes. Queue state is advanced after HTTP success. No copies of individual log messages are stored. Locks serialize cron, configuration and test operations on a single instance with shared data directory. If HTTP delivery is accepted but the connection or process fails before the local success is recorded, a retry may cause a duplicate; exactly-once network delivery is not guaranteed.
- The settings panel displays queue count, last successful send, next daily time, retry and collection gap. Refresh on demand. Disabled or demoted accounts are excluded. If an account regains administrator rights, review the profile and restart monitoring by disabling and re-enabling.
- For test failures verify the exact server URL, client subscription, token, connectivity from Nextcloud, and TLS trust. Never share credentials or log details. If the test succeeds but automatic delivery does not, review enabled state, severities, mode and cron.

## Native Nextcloud notifications (since 1.0.24)

Open **Settings → Nextcloud notifications**. This optional personal profile sends notifications to your own Nextcloud bell through the native notification API. The Nextcloud Notifications app must be enabled for your account. No NTFY server, topic, or token is needed. The test button works even before activating automatic notifications; after edits, save first. Click a notification to open Hc LogManager.

Select the severities, mode (batch, daily, or both), quiet and maximum waiting time, local reporting time and zone, and optional alarm threshold. All scheduling, counting, retry, gap and alarm rules described above also apply to this profile. For example, with a normal count of 30 and an increase of 100 percent, the alarm triggers at 60 selected entries (subject to the configured minimum). The next available cron run delivers the alarm, not the exact instant of the log entry. 

Both channels are disabled by default for new profiles. Existing NTFY settings, token and queued counts are preserved on upgrade. Each channel has its own enabled flag, filters, settings, queue, test cooldown, last-send status and retry schedule. Either, both or neither can be active; choosing the same levels on both deliberately produces a notification on each. A failed transport does not stop the other channel. Activation starts from the current statistics snapshot, not historical entries.

Native messages contain only the fixed localized title, selected severity counts, and a link to the app. No individual log entry, credentials, exception or user details are included. Delivery uses Nextcloud itself, not the NTFY HTTP transport. Any forwarding or mobile push is managed by Nextcloud and the recipient's own configuration. Successful status indicates acceptance by the native API, not reading or mobile receipt. If the Notifications app is unavailable, the test reports failure and automatic delivery retains counts for retry. As with other delivery, interruption immediately after acceptance can cause a duplicate. Previously delivered notifications remain in the bell until dismissed; disabling stops future automatic delivery only.
