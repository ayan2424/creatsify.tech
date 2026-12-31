# AI and automation

## Rewrite controls

The default is the local guide. An existing API key alone never turns on external calls. For optional staff rewrites, configure PHP cURL, CHAT_DRAFT_KEY and a comma-separated CHAT_DRAFT_MODELS list of approved OpenAI models. CHAT_DRAFT_MODEL is the single-model fallback. Open Integrations → Staff suggestions as Super Admin, select the provider, set the daily request cap and save. Zero stops external calls. Set a separate billing limit at the provider if a currency cap is required.

The shared UTC counter reserves requests before dispatch, including timeouts. Token totals only include provider-reported usage. Disabling and re-enabling does not reset usage. A timeout, missing credentials or an exhausted budget leaves the local guide available. Only the published service description is eligible for rewriting. Pricing, customer messages, CRM records and briefs stay local. Review the generated text before sending.

## Fluffy

Choose Build a project brief in public chat. Visitors can switch the brief prompts between English and Roman Urdu, select a published package or ask the team, review their requirements and explicitly share them with a person. The browser checks the package again before sharing. A changed or withdrawn package requires review. A chat preference is user-provided context. Recheck prices in the approved catalogue before quoting. The brief builder uses no AI provider.

## Staff assistant

Use the pen button in the staff header. Choose a task and find a source by label or record ID. The assistant uses local templates and existing access rules. Search and draft generation both check row access. The traffic comparison uses two rolling seven-day windows of recorded visits. Edit and copy the result, then use the original authorized workflow for approval. There is no direct send, publish, assignment or billing action in the assistant. Private records never go to the optional rewrite provider.

## Workflow builder

Open Automations → New workflow. Choose the trigger, condition, delay in minutes and action. A dry run counts current matches, including records that previously ran. It never sends a message or queues an action. Saving creates a paused workflow. Activation requires automation publish rights and full view access to the source module. Assignment and welcome actions also require the relevant assign or send permission. Check the active rules before enabling another for the same audience.

| Trigger | Eligibility |
| --- | --- |
| Assignment | Unassigned active inquiries |
| Follow-up | New or in discussion |
| Unanswered chat | Waiting for a person without an owner |
| Proposal expiry | Pending within seven days |
| Invoice | Open balance due within seven days or overdue |
| Task deadline | Unfinished work due within seven days or overdue |
| Milestone | Incomplete milestone due within seven days or overdue |
| Onboarding | Contract signed or active client |
| Review moderation | Pending review |
| Project feedback | Delivered project |
| Renewal | Latest accepted contract due for renewal within 30 days |
| Escalation | High or urgent open ticket |
| Payment failure | Failed order |
| Welcome | New subscriber confirmation after activation |

Every trigger supports an internal team reminder. Keep personal information out of the shared text. Assignment can also assign an eligible inquiry owner. Welcome can send an approved plain-text email with an unsubscribe link. All other external actions, including payments, require human review. Welcome requires [newsletter configuration](studio-jobs.md), fresh consent and a non-suppressed address. Existing subscribers do not receive a retroactive welcome.

The existing studio worker discovers up to 50 matches per workflow and processes up to 25 due runs per tick. The clock starts at discovery. Eligibility, approver access, owner availability and consent are checked again at execution. Each workflow processes a source record once. Pausing cancels pending runs. Reactivation never replays cancelled records. A new workflow can match an existing record again. Review recent history and keep separate rules from overlapping. Existing legacy reminders retain their original scheduling rules.

A failed transaction before external submission retries after five minutes, up to three attempts. Explicit failed runs can be retried with approval. A lost or unclear SMTP result is quarantined as uncertain. Check the mail provider log before taking any follow-up action. Never automatically resubmit an uncertain delivery. Pausing cannot recall an action that already started.

Before rollback, pause active workflows, stop the worker, check outstanding sends and preserve the workflow and consent history. Before reverting AI controls, disable any legacy provider configuration on the server.
