# Contact and support retries

The browser keeps the form and request ID in memory after a failed submission. Retrying unchanged values returns the committed receipt. A deliberate edit is a new request. Reloading or leaving the page discards the draft, including purchase references. The PHP transaction writes the receipt and intake record before external dispatch. The receipt table contains a digest, record reference and timestamp. Include it in normal database retention and backup reviews.

Turnstile is optional. To enable it, configure the approved hostname at Cloudflare, set NEXT_PUBLIC_TURNSTILE_SITE_KEY in frontend production build settings, rebuild and check both forms. Then set TURNSTILE_SECRET in the PHP environment. The secret stays on the server. On rollback remove the PHP secret before disabling the client widget. Check that the CSP permits challenges.cloudflare.com scripts and frames. Provider outages leave entered values in place.

For mobile 503s, note the request path, time, status, Cloudflare Ray ID and whether it was a navigation, prefetch, API or asset request. Compare the edge log against Nginx upstream status, PHP-FPM and PM2 logs. Check both a fresh tab and an installed service worker. Avoid logging form bodies, credentials or cookies. Reproduce submissions only against isolated fixtures.
