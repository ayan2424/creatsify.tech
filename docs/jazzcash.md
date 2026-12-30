# JazzCash hosted checkout

This adapter targets the password-free MPAY 2.0 hosted merchant form profile described by [PakPay PHP 2.6.2](https://packagist.org/packages/pak-pay/pak-pay#v2.6.2). Confirm the profile and exact response fields with JazzCash for your merchant account first. If your account requires a password in the page, leave JazzCash off. Never put a gateway password, MPIN or integrity salt in client code.

1. Set the site's HTTPS `APP_URL` and configure `PAY_JAZZCASH_SANDBOX_MERCHANT_ID` and `PAY_JAZZCASH_SANDBOX_INTEGRITY_SALT` in the server environment. Use fresh, separate merchant credentials for `PAY_JAZZCASH_LIVE_*`.
2. Configure the form return and signed notifications as POST to `/api/webhooks/payments/jazzcash/sandbox` on this origin. Live uses the matching `/live` endpoint. Confirm IPN support even if the buyer closes the checkout.
3. In Studio integrations select the online payment policy and JazzCash sandbox. Test a PKR invoice and compare the ledger history to the merchant dashboard. Confirm declines, duplicate delivery and refund amounts. Only activate live after merchant approval and successful sandbox reconciliation.

Requests use the original PKR amount in paisa. The form carries the order reference twice, the expiry and a secure hash. Signed form notifications require the same merchant, PKR, transaction reference, retrieval reference and success code. Pending codes do not mark the invoice paid. The ledger independently checks the amount, currency and original order. The buyer's page alone is never proof.

Initiate refunds through the merchant portal. Automatic refund recording requires a signed REFUND notification containing the original transaction reference, a distinct retrieval reference and the individual refund in paisa. If this profile is unavailable, reconcile with the merchant statement and retain the provider evidence for finance review. Studio prevents manual refunds against provider-originated entries. This release has local fixture coverage only. The merchant API, processor account and actual money movement were not tested.
