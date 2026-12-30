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
