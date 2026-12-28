# Creatsify on aaPanel

## Existing PHP site

Keep the existing PHP site, SSL certificate, database and admin credentials. Next.js renders the public pages and Fluffy. PHP serves the dashboard, API, forms, webhooks and sitemap. Nginx serves both on the same domain. Only Nginx needs a public port.

**First migration order matters.** The current release removes the old PHP page templates. Build the frontend in a separate directory and switch Nginx before updating the live PHP checkout. Pulling the new code into a PHP-only live site first can leave the homepage returning 404.

### 1. Check the existing site

- Back up the current site, PHP environment file, uploads, database and aaPanel URL rewrite text. Record the current Git revision or release directory.
- Keep the existing PHP site's running directory at `/public` relative to its project root, for example `/www/wwwroot/creatsify.tech/public`. Keep PHP-FPM enabled. The example uses PHP 8.4 and Nginx.
- Run the checks from the VPS. The API should return JSON with `success: true`. If the server cannot reach its own HTTPS domain, fix DNS, TLS or firewall access before building.
- In aaPanel's App Store install Node.js 22 LTS with npm and enable its command-line environment. Install PM2 once if needed. Use the same unprivileged deployment account for the project, npm and PM2. These examples assume that account can create the new checkout.

```bash
node -v
npm -v
pm2 -v
curl -fsS https://www.creatsify.tech/api/v1/home | node -e 'let s=""; process.stdin.on("data",d=>s+=d).on("end",()=>{if(!JSON.parse(s).success)process.exit(1); console.log("PHP API OK")})'
```

If PM2 is missing, install it with `npm install -g pm2` using the Node environment for that account. Check that port 3000 is free. Do not start a second aaPanel Node project for this same process.

### 2. Build Next.js alongside the live site

Use a new folder outside the current PHP document root. The example uses the canonical HTTPS host `www.creatsify.tech`. If the domain changes, edit both values in `frontend/.env.production.local` **before** building. The backend value is the PHP site's origin without a trailing slash or `/api`. Never point it to the Next.js port. Keep database passwords in PHP's existing environment.

```bash
git clone --depth 1 --branch main https://github.com/ayan2424/creatsify.tech.git /www/wwwroot/creatsify-web
cd /www/wwwroot/creatsify-web/frontend
cp -n .env.production.example .env.production.local
npm ci --include=dev
npm run build
cd ..
pm2 start deploy/ecosystem.config.cjs
pm2 status
node deploy/check-site.mjs http://127.0.0.1:3000
```

Stop if the build or checks fail. Inspect `pm2 logs creatsify-frontend --lines 60`. Keep port 3000 bound to loopback. For reboot recovery run `pm2 startup`, follow the command it prints for the same account, then run `pm2 save`.

### 3. Switch the existing domain

In **aaPanel → Website → existing PHP site → URL rewrite**, save a copy of the old rules. Replace the PHP-only rules with the **contents** of [deploy/aapanel-nginx-hybrid.conf](deploy/aapanel-nginx-hybrid.conf) from the new checkout. Keep aaPanel's SSL, PHP handler and certificate validation settings. Avoid adding a second `location /`, a second site for the same domain or a separate full-site reverse proxy. If aaPanel already has a proxy for `/`, resolve that conflict first.

Validate with `nginx -t` or aaPanel's configuration test and reload Nginx if the panel has not already applied it. Purge any cached 404 responses at the CDN. Leave caching disabled for admin pages, API calls and forms.

```bash
cd /www/wwwroot/creatsify-web
node deploy/check-site.mjs https://www.creatsify.tech
```

The check requests the API, homepage, a Next.js chunk, admin login, sitemap, logo, CSS, font, player and a byte range of Fluffy's GLB. A model response of 206 is normal. Also open the site on mobile, sign into the existing dashboard and check a project detail page.

### 4. Update the existing PHP release

When the new homepage works, update the PHP site to the matching revision using its usual deployment procedure. Keep `.env`, `storage/`, user uploads and the existing database. Skip the installer and demo seeder. For a clean Git-managed PHP checkout already tracking the same main branch, use `git pull --ff-only origin main` in its root. Check for local edits first and resolve any divergence before updating. Re-run the public check. Keep the Node process in the dedicated web checkout.

### Later releases and rollback

Update the web checkout with `git pull --ff-only origin main`, run `npm ci --include=dev` and `npm run build` in `frontend/`, then `pm2 restart creatsify-frontend --update-env`. Schedule a maintenance window for in-place builds or use a separate release directory to avoid mixing old and new Next.js chunks. Update the PHP checkout for matching backend changes.

If the first switch fails while the previous PHP code is still installed, restore the saved rewrite and reload Nginx. After the PHP cleanup has been deployed, restore both the previous PHP release and the old rules to roll back to PHP pages. Restoring the rewrite alone cannot bring back the removed templates.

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
5. Done! The installer automatically migrates all 17 tables, generates default sections and admin credentials, writes `.env`, and locks the setup.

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
