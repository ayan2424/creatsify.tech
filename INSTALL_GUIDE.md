# Creatsify on aaPanel

## Existing PHP site

Keep the existing PHP site, SSL certificate, database and admin credentials. Next.js renders the public site, Fluffy, login and all staff pages under `/admin`. PHP serves `/api/v1/admin/*`, public APIs, forms, webhooks and the sitemap. Nginx serves both on the same domain. Only Nginx needs a public port.

### 1. Confirm the project layout

Use one Git checkout for both runtimes. The examples assume the project directory is `/www/wwwroot/creatsify.tech`. Substitute the actual folder from aaPanel Files if different.

| Setting | Value |
|---|---|
| Website running directory | `/public` relative to the repository |
| Node project working directory | `frontend/` in the same repository |
| Production Node address | `127.0.0.1:3010` |
| PHP handler | Existing aaPanel PHP 8.4 |
| HTTPS origin | `https://www.creatsify.tech` |

Keep the SSL settings, PHP handler, database, uploads, `.env` and `storage/`. Save the old rewrite and a rollback copy of the working release. Skip the installer and seeder on an existing site.

### 2. Verify the existing Git deployment

Check the deployment log for the new main commit, the frontend build and a restart of the existing Node project. Use one process manager. With aaPanel Node Project, select the existing project and run its start script. With PM2, the included `deploy/ecosystem.config.cjs` points to the same frontend and port. Do not start a second instance.

Use Node 22 LTS and set `PHP_BACKEND_URL` and `NEXT_PUBLIC_SITE_URL` in `frontend/.env.production.local` to the public HTTPS origin before building. See `frontend/.env.production.example`. PHP credentials belong in the private backend environment. If automation only updates the Git checkout, include these build steps in the existing deploy job during maintenance, then restart the Node project after a successful build.

```bash
cd /www/wwwroot/creatsify.tech/frontend
npm ci --include=dev
npm run build
```

If the local Node URL `http://127.0.0.1:3010/admin/login` returns 404 on the server, check the Node project directory, build log and running version first. Verify `frontend/public/studio-sw.js` is present. If both routes work on loopback and fail on the public site, check the URL rewrite and CDN cache.

#### Existing aaPanel webhook

Use [deploy/aapanel-webhook.sh](deploy/aapanel-webhook.sh) with the existing single checkout. Before using it, review the checkout path, Node binary path, HTTPS domain and PM2 account. Use an authenticated GitHub webhook limited to pushes on main. Protect the deployment branch and restrict webhook editing. The script uses Bash, Git, flock, curl, npm and PM2. Keep the webhook secret private.

Save a reviewed copy outside the web root, for example `$HOME/creatsify-deploy.sh` under the current PM2 owner. Replace the old webhook body with the command below. Run it from the same account that owns the running PM2 process. Avoid running as root where possible.

```bash
#!/usr/bin/env bash
exec bash "$HOME/creatsify-deploy.sh"
```

The first run installs dependencies and builds. Subsequent runs compare against the last working local frontend revision. A failed build is retried on the next run. When local checks pass but public checks fail, verify the URL rewrite, reload Nginx and rerun the hook. Use `FORCE_BUILD=1 bash "$HOME/creatsify-deploy.sh"` for a one-time rebuild after an environment change. This is an in-place build. Keep a rollback copy and allow for a maintenance window. Update the private script copy after reviewing any future script changes.

### 3. Switch the existing domain

#### aaPanel Config and URL rewrite

The **Config** tab contains the existing Nginx server block. For this host it already loads the panel-managed URL rewrite once through `include /www/server/panel/vhost/rewrite/creatsify.tech.conf;`. Keep that line, the PHP 8.4 handler, the certificate verification include and the panel markers. No edit to Config is needed for the routing change when this include is present.

The [optional site configuration example](deploy/aapanel-site.conf.example) belongs exclusively in Config for the matching creatsify.tech virtual host. It keeps HTTP/2 and HTTP/3, uses TLS 1.2 and 1.3, disables early data and session tickets, and advertises h3. Back up the active configuration and compare extension, redirect, certificate and log paths before adopting it. Check the current Nginx build supports the existing QUIC settings. Validate the entire server configuration through aaPanel before reloading.

The **URL rewrite** tab contains the routing rules inside the server block. The exact service worker location takes precedence over the generic JS cache rule. Do not duplicate these rules in Config, the reverse proxy tab or an extension include. If Nginx reports a duplicate location, inspect its file and line number before changing anything else.

In **aaPanel → Website → existing PHP site → URL rewrite**, replace the old rules with the contents of [deploy/aapanel-nginx-hybrid.conf](deploy/aapanel-nginx-hybrid.conf). Alternatively, if the absolute file path is correct and Nginx has read access, replace the old rules with just this single line.

```nginx
include /www/wwwroot/creatsify.tech/deploy/aapanel-nginx-hybrid.conf;
```

Choose one method. Keep only one `location /` and remove the old PHP rewrites for `/admin` and `/admin/`. Validate and reload Nginx after any change to the included file. Purge stale 404 responses and bypass CDN caching for staff pages, API calls, forms and the service worker.

For 20 MB uploads, set PHP upload_max_filesize to at least 20M and post_max_size to at least 22M. Check upstream upload limits. Allow the backend to create its new tables and columns.

```bash
cd /www/wwwroot/creatsify.tech
node deploy/check-site.mjs https://www.creatsify.tech
```

The check covers the public site, staff login and deep links, guest API, PWA, sitemap, brand assets and a byte range of Fluffy's GLB. A model response of 206 is normal.

### 4. Configure server features

- Set `APP_URL` to the canonical HTTPS origin. Use production mode, disable debugging and demo mode, and require HTTPS. Check [session storage, optional DESK_MFA_KEY and SMTP recovery](docs/desk-security.md).
- Install [Excel and PDF dependencies](docs/desk-exports.md) under `tools/exports` on the PHP host. Add separate aaPanel cron jobs every minute as the site user for `tools/desk-exports.php` and `tools/studio-worker.php`. Keep any existing staff alert worker.
- Follow [jobs and recovery](docs/studio-jobs.md) to create distinct private keys for backups and newsletters. Keep backup files outside the web root. Verify an isolated restore before relying on a schedule. Leave mass sending disabled until consent, SMTP and unsubscribe flows are tested.
- Verify [SEO, PWA and offline behaviour](docs/search-and-install.md). Test your existing owner login, another account with limited access, a table export and logout. Ensure direct navigation to `/admin/crm/clients` works.

### Later releases and rollback

Keep the single checkout in sync with main through the existing deployment job. Verify the build and restart logs on each release. To roll back, restore the working Git revision, rebuild its frontend, restart Node and restore the matching Nginx rules. Test the configuration before reloading Nginx. Reverting only the rewrite cannot bring back the removed PHP templates.

## Fresh PHP installation only

For a new server, configure the PHP site with its running directory set to `/public`. Use the PHP setup steps below once, ensure the API is routed through `public/index.php`, then follow the Node and Nginx steps above. The hybrid rules can be used while setting up the API. Public pages require the running Node process.

### MySQL database
1. Go to **aaPanel -> Databases**.
2. Click **Add Database**.
   - Database name: `creatsify_db` (or your preferred name)
   - Username: `creatsify_db`
   - Password: copy the generated password
3. Click **Submit**.

### PHP installer
1. Open your browser and go to:
   ```
   https://www.creatsify.tech/install.php
   ```
2. Enter your database details from the previous step:
   - Host: `127.0.0.1`
   - Database Name: `creatsify_db`
   - Username: `creatsify_db`
   - Password: `<your database password>`
3. Set your Super Admin email and password.
4. Click **Run Migration & Finish Setup**.
5. Done! The installer initializes the database, generates default sections and admin credentials, writes `.env`, and locks the setup.

---

## Alternative: Direct `.env` Configuration (No Installer)

This option assumes an existing database with a provisioned administrator. The SQL imports alone do not create the owner. Use the installer on a new database. For an existing account see [administrator recovery](ADMIN_GUIDE.md).
1. In **aaPanel -> Files**, open `/www/wwwroot/creatsify.tech/`.
2. Create or edit `.env`:
```env
APP_NAME="Creatsify Studio"
APP_ENV=production
APP_DEBUG=false
APP_URL="https://www.creatsify.tech"
APP_TIMEZONE="Asia/Karachi"

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=creatsify_db
DB_USERNAME=creatsify_db
DB_PASSWORD="your_database_password_here"
```
3. Create `storage/installed.lock` to signal that installation is complete:
```bash
touch /www/wwwroot/creatsify.tech/storage/installed.lock
```

### PWA and search verification

Public pages link to `/creatsify.webmanifest`, built from `public/site.webmanifest` in the shared checkout. Staff use `/studio.webmanifest`. Existing installations retain their IDs. The original static URL also works with the latest [URL rewrite](deploy/aapanel-nginx-hybrid.conf). Keep the site Config separate. For a server still serving the old URL as binary, replace only its existing rule in **URL rewrite** with the following block.

```nginx
location = /site.webmanifest {
    types { application/manifest+json webmanifest; }
    expires -1;
    try_files $uri =404;
}
```

Check response headers at the origin and edge after the deploy. Manifests should use application/manifest+json. The current registration uses /studio-worker at the same root scope, bypassing static JavaScript caching. Exclude /studio-worker, /studio-sw.js, /offline.html and the manifests from forced edge TTLs. Purge stale copies once if needed. The worker should revalidate on each update. Test offline navigation to a staff page and reconnect without caching staff responses. Submit https://www.creatsify.tech/sitemap.xml in the verified Search Console property and check indexing there.

### Release and worker checks

Open the aaPanel website directory and run the following read-only checks under the existing PM2 account or an equivalent private aaPanel shell task. Remove a one-time check after reviewing the log.

```sh
set -eu
cd /www/wwwroot/creatsify.tech
export PATH="/www/server/nodejs/v26.13.0/bin:$PATH"
git rev-parse HEAD
node --version
pm2 describe creatsify-frontend
/www/server/php/84/bin/php tools/readiness.php
EXPECTED_FRONTEND_TREE="$(git rev-parse HEAD:frontend)" node deploy/check-site.mjs https://www.creatsify.tech
```

The public /release endpoint reports the Git commit and frontend directory revision captured at build time. Backend-only pushes can have a newer HEAD. Check the directory revision against the checkout. A missing Git executable or unreadable Git metadata during build produces a null revision. Confirm the checkout owner and build environment before rebuilding.

Readiness reports required checks as PASS or FAIL. Optional CHECK entries may be deliberately disabled. READY means configured locally. It does not confirm delivery. Check worker history, [queue schedules](docs/studio-jobs.md), [report dependencies](docs/desk-exports.md), provider sandboxes and a restore drill separately. Do not publish full PM2 or private environment logs.

The [versioned webhook](deploy/aapanel-webhook.sh) serializes deployments and checks the deployed frontend revision. A script pasted previously into aaPanel remains independent of Git. Review its contents before replacing it. For least-privilege migration, first stage an isolated checkout as a dedicated unprivileged PM2 owner with a read-only deploy key, matching Node version, isolated PM2 home, separate application credentials and no outbound providers. Confirm file ownership, private storage, process restart and rollback on a separate loopback port. Schedule any production user change separately to avoid running two processes on port 3010.

**Local tests** — Run `bash tests/webhook.sh` for isolated build failure and recovery scenarios. With the report dependencies installed, PHP 8.4 and a disposable localhost database configured, run `CREATSIFY_LOCAL_TEST=1 php tests/operations/report-queue.php` for CSV, Excel and PDF queue processing. Keep production data out of test environments.

### Optional visitor measurement

Visitors opt in on the public site and can change their choice on /privacy. Reports count consenting sessions. The repeat estimate uses a boolean cookie for 90 days. The preference cookie also lasts 90 days. Neither holds a unique browser ID. A session expires after 30 minutes without activity. Expect a change in measured volume when comparing to pre-consent dates.

- Set TRAFFIC_CAMPAIGNS to a comma-separated allowlist of lowercase public campaign slugs. Other values appear as Unknown. Do not put customer details in marketing URLs.
- Country and city remain Unknown unless a trusted server-side GeoIP resolver supplies FastCGI parameters CREATSIFY_GEO_COUNTRY and CREATSIFY_GEO_CITY. Never map raw client headers to these values.
- After verifying a backup and approving expiration, set TRAFFIC_PRUNE_ENABLED=true and schedule the existing studio-worker.php job. Each tick removes at most 2,000 rows per traffic table older than 90 days. Keep this off until approved. Review any older analytics_visits archive separately. The new tracker no longer writes to that archive.
