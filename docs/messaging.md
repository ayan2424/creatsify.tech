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
