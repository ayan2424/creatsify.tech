# Browser policy and privacy

The Next production build defaults to Content-Security-Policy-Report-Only. The initial policy allows inline Next hydration, inline styles, WebAssembly for the 3D decoder and the Turnstile origin. It restricts framing, form targets and object embedding when enforced. Inline script support still requires escaping dynamic data. Do not treat this baseline as a nonce policy.

Run `php tools/policy.php` from the private checkout. Reports use the CSP report content type. The receiver stores counts for a fixed list of effective directives, without samples, document URLs or IPs. Treat counts as untrusted signals. Review spikes against deploy times, browser developer tools, real integration tests and local reproduction. A zero count alone cannot prove coverage.

Keep report-only while testing visitor, staff and client routes, analytics consent, Turnstile, Fluffy, checkout redirects and payment returns. Before enforcement run these on staging, check the policy counts and confirm every required origin. Set STUDIO_CSP=enforce in the Next build environment and rebuild only after that review. Rebuild without the flag for rollback.

Keep APP_ENV=production and APP_DEBUG=false on the server. Private application logs carry a reference, error type and source location. Match the reference in API failures. The worker expires daily application logs after 14 days and CSP counters after 14 UTC days. Check cron, protect legacy logs, and apply separate server-level retention to Nginx and PHP-FPM logs. Existing backups and legacy logs remain private and unchanged.

Test fresh installs with npm ci, npm audit, the production build and the access, session, CSRF, permission, payment and messaging suites. Keep demo mode off and verify provider signatures using local fixtures only. For alerts see the operations runbook.
