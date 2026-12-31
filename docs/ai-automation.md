# AI and automation

## Rewrite controls

The default is the local guide. An existing API key alone never turns on external calls. For optional staff rewrites, configure PHP cURL, CHAT_DRAFT_KEY and a comma-separated CHAT_DRAFT_MODELS list of approved OpenAI models. CHAT_DRAFT_MODEL is the single-model fallback. Open Integrations → Staff suggestions as Super Admin, select the provider, set the daily request cap and save. Zero stops external calls. Set a separate billing limit at the provider if a currency cap is required.

The shared UTC counter reserves requests before dispatch, including timeouts. Token totals only include provider-reported usage. Disabling and re-enabling does not reset usage. A timeout, missing credentials or an exhausted budget leaves the local guide available. Only the published service description is eligible for rewriting. Pricing, customer messages, CRM records and briefs stay local. Review the generated text before sending.

## Fluffy

Choose Build a project brief in public chat. Visitors can switch the brief prompts between English and Roman Urdu, select a published package or ask the team, review their requirements and explicitly share them with a person. The browser checks the package again before sharing. A changed or withdrawn package requires review. A chat preference is user-provided context. Recheck prices in the approved catalogue before quoting. The brief builder uses no AI provider.

## Staff assistant

Use the pen button in the staff header. Choose a task and find a source by label or record ID. The assistant uses local templates and existing access rules. Search and draft generation both check row access. The traffic comparison uses two rolling seven-day windows of recorded visits. Edit and copy the result, then use the original authorized workflow for approval. There is no direct send, publish, assignment or billing action in the assistant. Private records never go to the optional rewrite provider.
