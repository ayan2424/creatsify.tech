# Studio jobs and recovery

Use the same PHP build, user account, database and environment as the site. Give the app user CREATE privileges for the initial schema setup. Under aaPanel, configure a cron shell task once per minute. Replace the example paths with the installation paths.

```sh
cd /www/wwwroot/creatsify.tech && /www/server/php/84/bin/php tools/studio-worker.php
```

Only one worker runs at a time. Check Scheduled jobs for the UTC heartbeat and history. Internal staff alerts keep their existing worker. The studio worker processes up to ten queued jobs per tick. Campaign failures with uncertain SMTP acceptance require provider review to prevent duplicate email. An SMTP submission alone cannot confirm receipt, opens, clicks or a bounce. No tracking pixels are inserted.

## Newsletter

Configure the public HTTPS APP_URL and verified SMTP sender, TLS or SSL and credentials. Set NEWSLETTER_KEY to a fresh high entropy secret of at least 32 characters, for example the output of `php -r 'echo bin2hex(random_bytes(32));'`. Preserve this key separately. Changing it invalidates confirmation and unsubscribe URLs, including URLs in previously sent campaigns. Set NEWSLETTER_ENABLED=true only after cron and delivery are ready. Pausing signups also pauses dispatch. Keep the key configured so unsubscribe remains available.

The public footer shows a subscription form when enabled. Confirmations expire after 24 hours. Links use URL fragments and require explicit confirmation so link scanners cannot activate subscriptions. Staff can save drafts, preview, send tests to their own verified account address, approve campaigns, stop unprocessed sends, and suppress addresses. Blank send times run on the next tick. Approval snapshots confirmed addresses for the selected segment. Each recipient's consent and segment are checked again before dispatch. Unsubscribe and suppression do not depend on CRM membership. Use a dedicated mail provider integration with bounce handling and one-click unsubscribe headers before bulk high-volume sending.

Automation rules start paused. Internal reminders only apply to records created after the rule. The minimum age counts from record creation. Unpausing can process an existing backlog, up to 50 matches per rule per tick. Reminders appear in the shared staff notification feed. Avoid customer details in notification labels.

## Recovery

Create an empty directory outside the project and all public roots with mode 0700 owned by the web and cron user. Set BACKUP_DIR to its absolute path. Configure BACKUP_KEY using independent output from `php -r 'echo base64_encode(random_bytes(32));'`. Store a separate, secure copy of this key. PHP needs sodium and PDO MySQL. Configure retention before the first scheduled run. Daily, ISO-weekly or monthly jobs run on the first available tick of each UTC period. Retention counts snapshots, including manual snapshots. Download an encrypted archive to a separate private location after backup and test restoration regularly.

Backups include base-table structure and rows, plus regular files under public/uploads and public/assets/uploads. Restore newer archives with a reader that supports both prefixes. Earlier archives may omit CMS uploads and require a separate copy of that directory. They exclude symlinks, application code, SQL views, triggers, routines, server configuration, and .env secrets. Keep these separately. InnoDB data uses a repeatable-read snapshot. For synchronized media and database changes, take the snapshot with writes paused. Monitor available disk space.

On the server with the original keys, replace the example filename with a verified archive from Backup & restore.

```sh
php tools/studio-worker.php --restore-to-staging studio-YYYYMMDD-HHMMSS-xxxxxxxx.vault --confirm
```

The CLI verifies all encrypted frames, creates a safety snapshot and extracts database.sql and uploaded files into a fresh private directory. It never overwrites the active site. Protect this directory as sensitive plaintext. Import the SQL into an **empty isolated database** on the matching database version using the MySQL or MariaDB client. Test with a separate deployment and no outbound email, scheduled jobs or workers. Reconcile newer unsubscribes, sessions, pending messages and queued jobs before restoring service. For an authorized cutover, put the site into maintenance, pause workers, switch the DB and uploads together, revoke restored sessions, verify permissions and uploads, then resume workers. Roll back both DB and uploads together if verification fails. Remove staged plaintext after verification.

### Audience controls and campaign results

In Newsletter → Subscribers, open Tags & consent. Add up to 12 comma-separated tags. Profile history records requests, confirmation, unsubscribe and suppression events from this release onward. Existing subscriber dates are retained. Assigning a tag never opts a person in.

In New campaign, choose the segment, optional required tag, time and optional second subject. A saved campaign can be reused with Use as template. Test each subject separately. Review the audience before approving. The worker snapshots one variant per recipient using a deterministic split. Small groups may be uneven. Consent, suppression, tag and segment are checked again before the worker submits. A new signup cannot reactivate an old scheduled message.

The campaign review separates SMTP submissions from delivery, conversions, bounces and complaints. To record events, configure the [signed relay](messaging.md). Include a verified numeric campaign ID, subscriber email, unique event ID and one of delivered, conversion, bounce or complaint. Examples follow.

```json
{"type":"delivered","id":"event-24","email":"person@example.invalid","campaign":42}
{"type":"conversion","id":"order-62","email":"person@example.invalid","campaign":42}
```

Only relay a conversion after validating the business event and its attribution on the server. Each event type counts once per campaign recipient. The relay requires an existing attempted submission for attribution. Hard bounces and complaints suppress the recipient even without a campaign ID. Event totals remain zero until a trusted feed is connected. No email opens are inferred.

Review uncertain campaign jobs against SMTP logs. Only mark failed when rejection is confirmed. Retry is a separate explicit action, blocked for stopped campaigns and jobs with recorded feedback. Rejections for confirmation emails require a fresh opt-in request.

Before reverting this release, pause the studio worker, stop active campaigns and reconcile outstanding submissions. An older worker does not understand the new tag and consent checks. Preserve the consent and suppression tables.
