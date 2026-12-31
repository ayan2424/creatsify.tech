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

## Staff inbox delivery

Use provider-approved static Meta templates with no variable fields. Set `WA_TEMPLATES=hello:en_US,staff_notice:en` using actual approved names. Set `WA_STAFF_TEMPLATE=staff_notice:en` to send a generic staff notification outside the support window. Without this template the worker pauses that alert. Free text requires an authenticated inbound message in the last 24 hours. STOP and UNSUBSCRIBE block WhatsApp until START. Respect provider opt-in rules even when a template is available.

Optional unit estimates use `INBOX_SMS_UNIT_USD`, `INBOX_WHATSAPP_UNIT_USD` and `INBOX_EMAIL_UNIT_USD` per SMS segment or submission. Missing prices mean unknown. Estimates cover desk submissions only. Check the provider invoice for actual charges. An interrupted or ambiguous dispatch blocks further sends to that address on the channel until a super admin verifies the provider outcome. Do not retry an accepted submission.

### Optional inbound relay

Keep `INBOX_EVENT_KEY` unset to disable. Use a dedicated high-entropy secret of at least 32 bytes on the backend and trusted relay. The relay must authenticate upstream provider events, validate email sender alignment and map reply references before posting JSON to `/api/webhooks/inbox` over HTTPS. Pass Unix seconds as `X-Event-Time` and hex HMAC-SHA256 of that timestamp, a dot and the exact raw body as `X-Event-Signature`. The clock tolerance is five minutes. Keep each provider event ID stable across retries. Retry with a fresh timestamp. Examples of normalized bodies follow.

```json
{"type":"email","id":"mail-1","inquiry":37,"email":"person@example.invalid","message":"Please send details"}
{"type":"sms","id":"inbound-2","phone":"+15550100101","message":"STOP"}
{"type":"bounce","id":"bounce-3","email":"person@example.invalid"}
{"type":"complaint","id":"feedback-4","email":"person@example.invalid"}
```

Use bounce for permanent failures only. Unknown inquiry and sender pairs are ignored. Use the regional relay for inbound SMS only. Native Twilio and Meta status endpoints handle receipts. An HTTP success from the regional gateway indicates submission only.

### Super admin delivery controls

Open Integrations, then Channels. The initial live policy preserves existing sender setup. It still requires valid credentials, consent and applicable templates. Paused, disabled and sandbox modes prevent staff inbox dispatch. Disabled also disables probes. Sandbox simulations run locally. A live connection check only verifies the TLS transport, without credentials or an external message. The supported SMTP probe ports are 465, 587 and 2525. Check the sender account separately. Staff alert jobs, password resets and newsletter jobs are separate systems.

The daily limit resets at database midnight. Pending and unconfirmed submissions reserve quota. A failed submission frees that reservation. After ten minutes, interrupted reservations appear alongside uncertain outcomes. Match the channel, time, masked recipient and units against the provider log before choosing Accepted or Rejected. If no unique match exists, leave it on hold. Neither option sends a message. After a confirmed rejection the agent can retry from the original thread. Staff alert retries and worker heartbeat remain in the queue panel.
