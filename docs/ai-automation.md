# AI and automation

## Rewrite controls

The default is the local guide. An existing API key alone never turns on external calls. For optional staff rewrites, configure PHP cURL, CHAT_DRAFT_KEY and a comma-separated CHAT_DRAFT_MODELS list of approved OpenAI models. CHAT_DRAFT_MODEL is the single-model fallback. Open Integrations → Staff suggestions as Super Admin, select the provider, set the daily request cap and save. Zero stops external calls. Set a separate billing limit at the provider if a currency cap is required.

The shared UTC counter reserves requests before dispatch, including timeouts. Token totals only include provider-reported usage. Disabling and re-enabling does not reset usage. A timeout, missing credentials or an exhausted budget leaves the local guide available. Only the published service description is eligible for rewriting. Pricing, customer messages, CRM records and briefs stay local. Review the generated text before sending.
