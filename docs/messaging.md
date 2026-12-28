# Desk messaging

Keep provider secrets on the PHP server. Settings password fields are write-only. Leaving one blank preserves the saved value. Revoke a key at its provider to disable it. Use the same public HTTPS hostname on Next.js and the PHP bridge. The PHP database user needs CREATE and ALTER for first use.

## SMS

1. Under Settings → SMS, enter a Twilio Account SID, auth token and a dedicated SMS number including its country code.
2. Set TWILIO_SMS_CALLBACK in the PHP .env to the exact public HTTPS address ending in /api/webhooks/twilio/sms. Omit query strings, redirects and trailing slashes.
3. In Twilio, set the number’s inbound messaging webhook to that same URL with HTTP POST. Outgoing Twilio requests include it as their status callback. Use a test number you control for verification. Confirm the incoming reply, the delivery status and opt-out behavior in the SMS inbox.
4. STOP disables outgoing SMS to that number. START resumes. The inbox estimates GSM-7 and Unicode segments. Carriers can bill differently. Review uncertain results with the provider before sending again.

The regional option requires SMS_PK_ENDPOINT and a matching HTTPS provider accepting form POST fields key, receiver, sender and msg. The old example gateway URL is no longer assumed. A successful HTTP response here only means submitted. Signed callbacks are specific to Twilio.

## Chat

Take a chat before responding. Release returns it to the team. A super admin can release a chat when the agent is unavailable. Resolving locks the conversation and permits one private score. The visitor can then start again.

Suggestions use published services and prices. To enable the optional staff rewrite button, set CHAT_DRAFT_PROVIDER=openai, CHAT_DRAFT_KEY and CHAT_DRAFT_MODEL in the PHP .env and enable PHP cURL. A click can incur provider charges. Only public service copy is used for the rewrite. Quotes and general briefing questions stay local. All suggestions require review and manual sending.

## Optional staff worker on aaPanel

The default is inline dispatch. The worker handles existing internal inquiry alerts (WhatsApp, SMS and email), chat handoff and ticket alerts (WhatsApp). It sends a short record reference and a desk link. Customer ticket confirmations stay inline. Only configured destinations are queued. Job rows contain record IDs and destination fingerprints, without message bodies or credentials.

1. Verify the PHP site’s APP_URL points to its public HTTPS origin. Check the admin destinations in Settings.
2. In aaPanel Cron, add a Shell Script task every minute. Use the actual PHP 8.4 binary and checkout path. For a standard layout the command is `/www/server/php/84/bin/php /www/wwwroot/creatsify.tech/tools/staff-alerts.php`. Run as the site user. The CLI needs the site .env, PDO MySQL and cURL. It will report disabled until enabled.
3. Set ALERT_WORKER_ENABLED=true in the PHP .env. Visit /admin/integrations as super admin. Verify a heartbeat within three minutes. A run handles up to ten records. Check the oldest pending time to size capacity.
4. Rate limits retry after 1, 5 and 15 minutes. Configuration errors pause until a super admin resumes. Unexpected timeouts, server errors and abandoned ten-minute claims become uncertain. Investigate at the provider before any manual replacement. Jobs older than a day expire. Deleted records, reassigned destinations and answered chats are skipped.
5. Drain the backlog before disabling. Set ALERT_WORKER_ENABLED=false to return new alerts to inline mode. Disabling leaves existing queued work on hold.
