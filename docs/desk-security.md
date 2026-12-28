# Staff sign-in and access

Use HTTPS, PHP 8.2+ with mbstring, PDO MySQL and sodium, and persistent PHP session storage. Set the PHP session lifetime to at least 1800 seconds. The desk expires idle sessions after 30 minutes or all sessions after 12 hours. My security can sign out other devices.

## Account recovery

Configure a trusted HTTPS `APP_URL` without query or fragment and a remote SMTP host using TLS or SSL. Forgot password always gives a generic response. Only the newest reset link works, for 15 minutes. It signs out all devices and preserves two-factor enrollment. Repeated requests are limited per account and remote address. In production, configure real IP forwarding only from trusted proxies.

## Authenticator setup

Set `DESK_MFA_KEY` to 64 random hex characters generated once outside source control. For example, run `php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'` and place the result in the private server environment. Keep the same value across app instances and redeploys. Store a separate protected backup. Losing this key makes existing authenticator codes unusable.

Open **My security** and choose **Set up authenticator**. Enter your current password. Add the manual key to a time-based authenticator app using six digits and 30-second intervals. Enter a fresh code and store the eight single-use recovery codes offline. Codes cannot be viewed again. To replace a lost device, sign in with a recovery code, turn off two-factor with another recovery code and your password, then enroll the replacement. Keep server and device clocks synchronized.

## Staff permissions

Owners can create roles under **Roles & access**. Built-in roles are fixed. A custom role requires View on every enabled module. For assignment-aware modules, choose assigned records or all records. Link project staff to their team profile in **Users**. Role edits revoke affected sessions, and an owner cannot disable, delete or demote their own account. Schema additions are applied automatically on first sign-in. Grant the migration user permission to create the desk security tables and add the optional unique user link on team members.
