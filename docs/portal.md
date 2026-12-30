# Client workspace

Open CRM → Clients → a client → Portal access as Super Admin. Verify the contact and organization first. Each contact sees the same client-facing records across the entire organization. Invitations last 24 hours. Revoke before changing ownership. An email address can only belong to one portal login. Deleting a contact invalidates access. Staff logins do not grant portal access.

Use HTTPS, the canonical APP_URL and authenticated TLS SMTP. Keep PORTAL_REGISTRATION unset for invitations only. The optional value `approval` adds a support request link for manual review. The value `purchase` permits activation for a previously staff-verified, linked, unrevoked Gumroad sale and the primary client email. Email proof is required in all cases. Do not enable purchase activation for organizations that need invite-only access.

Use the existing server DESK_MFA_KEY configuration and sodium for optional authenticator setup. Client credentials, devices, authenticator records and recovery codes are separate. Recovery links last 15 minutes and invalidate devices on use. They do not remove MFA. Keep the recovery codes offline. Sessions expire after 30 idle minutes or 12 hours.

## Publishing releases

First verify the Gumroad sale and link it from CRM. In the client timeline, the number after “Gumroad #” is the purchase ID. Under the private project directory `storage/software/<projects.id>/` place an immutable ZIP named for each version, for example `1.2.0.zip`, and a file named `catalogue.json`. Keep this folder outside the public document root and Git. Restrict write access to trusted operators. Back it up independently.

```json
{
  "product": "exact Gumroad product ID",
  "docs": "https://example.com/install",
  "installation": "Extract the ZIP and follow the installation guide.",
  "releases": {
    "1.2.0": {"sha256": "replace with the lowercase SHA-256 of the ZIP", "notes": "Describe changes here"}
  },
  "purchases": {
    "17": {"sale": "exact verified sale ID", "license": "purchased license reference", "versions": ["1.2.0"]}
  }
}
```

Replace 17 with the purchase ID. Add a version to the purchase only after confirming upgrade eligibility. All invited contacts on the account can access the license reference. Never include a seller access token. Keep the Gumroad receipt available for the original download. Without a matching manifest, the portal shows the order and no local downloads. Each prepared link is single-use, bound to the browser session and expires after five minutes. New preparations replace the previous link. A verified refund or dispute cuts off subsequent downloads. Confirm the refund webhook configuration and check the verified sales ledger before activation.

## Client review

1. Open /client after activation. The first-visit guide can be dismissed. Project titles and milestone titles, status and dates are visible to the client. Keep sensitive context in staff notes.
2. To publish a file, open the project in Studio → Delivery → Files. Approve a revision internally, then explicitly share it under Client portal. Future revisions start private. Hiding a file stops subsequent downloads. Previously downloaded files cannot be recalled. The organization can submit one decision per shared revision.
3. The billing tab uses the same net payments, credits and refunds as the staff ledger. The portal lists eligible payment channels. Issue the private link from the staff ledger. Invoice and receipt PDFs require the existing PDF dependencies.
4. Open CRM → Support tickets as Super Admin. In Meeting calendar, publish future half-hour appointments. Slots use UTC on the server and display in each browser's timezone. Clients may hold up to three upcoming meetings per organization. The portal is the calendar of record. No external calendar or video links are created.
5. Support shows public ticket replies and booking notices inside the workspace. Use Refresh to check for new updates. Resolved tickets accept one rating. Client attachments are private and limited to 2 MB each. Ticket readers in Studio must have the corresponding ticket scope.

## Release checks

For production commissioning, send a test invitation to an authorized address and test recovery, MFA, permissions, PDF output and the intended meetings on two devices. Configure the Gumroad seller and validate webhook delivery before publishing protected downloads. The automated checks use local records. Guest health checks verify only unauthenticated access and the reported Next build.
