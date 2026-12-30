# Client workspace

Open CRM → Clients → a client → Portal access as Super Admin. Verify the contact and organization first. Each contact sees the same client-facing records across the entire organization. Invitations last 24 hours. Revoke before changing ownership. An email address can only belong to one portal login. Deleting a contact invalidates access. Staff logins do not grant portal access.

Use HTTPS, the canonical APP_URL and authenticated TLS SMTP. Keep PORTAL_REGISTRATION unset for invitations only. The optional value `approval` adds a support request link for manual review. The value `purchase` permits activation for a previously staff-verified, linked, unrevoked Gumroad sale and the primary client email. Email proof is required in all cases. Do not enable purchase activation for organizations that need invite-only access.

Use the existing server DESK_MFA_KEY configuration and sodium for optional authenticator setup. Client credentials, devices, authenticator records and recovery codes are separate. Recovery links last 15 minutes and invalidate devices on use. They do not remove MFA. Keep the recovery codes offline. Sessions expire after 30 idle minutes or 12 hours.
