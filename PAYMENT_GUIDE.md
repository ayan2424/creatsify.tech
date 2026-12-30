# Client invoice payments

Custom work starts with manual invoicing. Software continues to use Gumroad. Staff never collect card or wallet credentials.

## Enable a payment option

1. Sign in as Super Admin. Open Integrations → Invoice payments. Choose inquiry only to disable link issuance, or manual for invoices. Add transfer instructions only if the account should appear on a private payment page.
2. To accept hosted payments, use a merchant account that is eligible for the country, currency and service. Set the HTTPS site origin in `APP_URL` and configure the server environment variables listed under each provider. Keep secrets outside version control. Studio shows only their presence. Each provider starts off and has distinct sandbox and live credentials.
3. Enable online providers and choose Sandbox for one provider. Configure its callback with the merchant. Confirm the correct callback URL and event types for the account. Use test transactions to verify checkout, duplicate handling, successful refunds and failure history. Sandbox events never change the real invoice balance.
4. Choose Live only after validating credentials, webhook delivery and authorization. Review outstanding checkouts before disabling a provider or replacing its keys. A disabled channel rejects callbacks. Reconcile open payments and request a provider retry after resolving delivery failures.

## Collect or renew

Open CRM → Clients → Billing ledger, select an invoice, then Payment options. Staff with billing send access can issue a private full-balance link and share it manually. Links expire after 24 hours. Replacements, payment setting changes and balance activity invalidate unstarted links. Revoke an unused link from the same screen. Reconcile manual transfers against bank records using the reference before posting payment.

The provider hosts checkout. A return page never marks an invoice paid. Confirm settlement in reconciliation history. Check events marked for review against the provider before editing the ledger. A failed redirect or timeout can leave checkout reserved for 35 minutes. Check the merchant dashboard before requesting another payment. Issue refunds in the provider dashboard and verify the resulting refund entry. Never issue another refund solely because of a delayed callback.

Staff with invoice creation permission can schedule monthly, quarterly or yearly invoices from a direct invoice. Select subscription or maintenance retainer and review each renewal before issuing it. The original amount, currency, tax and day of month carry forward. A short month uses its last day. Schedules do not debit customers or send automatic emails.

## Stripe Checkout

Use only with an eligible Stripe merchant account. This adapter accepts one-time card payments on Stripe’s hosted checkout domain. The card form never runs on the studio site. Check the provider’s account, currency and transaction limits before enabling it.

1. In Stripe test mode, configure a snapshot webhook at `https://www.creatsify.tech/api/webhooks/payments/stripe/sandbox`. Match the host to your configured HTTPS origin. Subscribe to `checkout.session.completed`, `checkout.session.async_payment_succeeded`, `checkout.session.async_payment_failed`, `checkout.session.expired`, `refund.created` and `refund.updated`.
2. Store the test secret API key in `PAY_STRIPE_SANDBOX_SECRET_KEY` and the endpoint’s signing secret in `PAY_STRIPE_SANDBOX_WEBHOOK_SECRET`. The API key needs permission to create Checkout Sessions. PHP requires HTTPS streams, a trusted certificate store and outbound HTTPS access to api.stripe.com.
3. Use Studio’s Sandbox setting to verify a test session, test refund, amount, currency and event history. Check that the invoice retains its original balance. A test event generated outside this workflow lacks the required order metadata.
4. For live activation, create a separate webhook ending in `/stripe/live` with the same event types. Configure `PAY_STRIPE_LIVE_SECRET_KEY` and `PAY_STRIPE_LIVE_WEBHOOK_SECRET`. Confirm the merchant’s live status and enable Live in Studio.

Only an authenticated paid session can settle a balance. A refund requires its own successful Stripe refund object matched to the payment intent. Early refunds receive a retry response until the payment is available. Keep the host clock synchronized. Stripe retries require fresh delivery signatures. If the customer cancels checkout, allow the reserved window to expire before issuing a replacement.

[JazzCash setup and supported merchant profiles](docs/jazzcash.md)

[Easypaisa setup and supported merchant profiles](docs/easypaisa.md)
