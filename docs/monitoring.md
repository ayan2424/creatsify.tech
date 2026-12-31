# Operations and release recovery

The hosting operator owns availability, certificate renewal, worker scheduling, storage and deployments. The studio administrator owns provider reconciliation and backup custody. Escalate a failed checkout, missed inquiry or unverified delivery to the administrator before retrying anything.

## Schedule

In aaPanel Cron, run this as the site operator every five minutes under the same account that can read the private configuration. Adjust the PHP and Node executable paths to the installed versions. Use aaPanel task failure notifications or a supervised scheduler to route failures to the on-call operator.

```bash
cd /www/wwwroot/creatsify.tech || exit 2
export PHP_BIN=/www/server/php/84/bin/php
/www/server/nodejs/v26.13.0/bin/node deploy/monitor.mjs
```

Run `node deploy/monitor.mjs --public` from an independent host on the same interval with direct HTTPS access. The external host needs only Node 22+ and the script. Watch for missing runs as well as failures. The app cannot detect its own host going offline from that same machine. Git deployments alone do not configure the scheduler.

Each invocation writes a current JSON summary under ~/.local/state/creatsify in health.json or public-health.json. Retain scheduler logs privately for 14 days. Exit 0 means checks passed, 1 means at least one alert and 2 means the monitor failed. ALERT and RECOVERED identify state transitions. Persistent faults continue to return 1. Optional flags show setup only. No credentials, delivery bodies or exception text are sent to an external provider.

## Triage

- Check portal, public pages, Next release and PHP API results separately. A redirect or unexpected body is a failure. Compare the frontend tree with the checkout. The commit in /release denotes the last frontend build and can predate a backend-only change.
- A direct TLS handshake checks trust and hostname. The lifetime threshold is 14 days. If the network requires a proxy, direct handshake failure leaves the expiry unknown. Repeat from an unrestricted monitoring host.
- Check the PHP runtime, debug and demo flags, database, logs and disk. A storage volume must have at least 10 percent and 512 MiB free. Five application incidents in 15 minutes require log review. Match incident references privately.
- Check the studio heartbeat at five minutes, overdue work at 15 minutes and interrupted jobs after two hours. Review failed or uncertain jobs from the previous day. The optional staff-alert worker also has its own heartbeat. Inspect uncertain provider outcomes before retrying. Messaging status uses observed failures and configuration, without test sends.
- If a backup cadence is active, investigate a missing encrypted snapshot or one older than the period plus two hours. Verify [the recovery procedure](studio-jobs.md) and bucket lifecycle. Keep private software releases in storage/software backed up independently.

## Release and recovery

Use the current deploy/aapanel-webhook.sh in the existing authenticated hook. The last-healthy and previous-healthy files in the same state directory change only after public checks pass. The frontend-revision file only tracks build reuse. A failed public check retains the previous healthy record.

1. Pause overlapping deployments. Compare the last healthy revision against the current commit and inspect the failing route. Check PM2, PHP-FPM, Nginx, the CDN and the worker. Retry a transient failure before changing code.
2. For a code regression, revert the offending release on main with git revert using the appropriate release tag. For several releases work newest first. Run the production build, type check, permission suite, plan checks, node --test tests/monitor.test.mjs and bash tests/webhook.sh. Push the tested revert to both main branches. The fixture rehearsal verifies an identical frontend tree after a failed deployment and a revert.
3. Verify the public checks and the new healthy marker. Use FORCE_BUILD=1 for stale output. Keep additive database changes. A code revert cannot retract messages, payments or external actions. Require a separately approved recovery procedure for any production restore.
