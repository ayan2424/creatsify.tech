# AGENTS.md — Operating Manual for AI Coding Agents on Creatsify.tech

> **Primary Instruction:** This is the tool-agnostic operating standard for all AI coding agents (Antigravity, Claude Code, Cursor, Codex, Windsurf, Aider) working on the **Creatsify.tech** platform. Read this file in full before proposing or executing any code modifications.

## Current delivery plan

Read [.planning/STATE.md](.planning/STATE.md), [decisions](.planning/DECISIONS.md), the [English engineering plan](.planning/MASTER-PLAN-EN.md), the [Roman Urdu owner plan](.planning/MASTER-PLAN-ROMAN-URDU.md) and the active [checklist](.planning/ROADMAP.md) before work. These owner decisions supersede older scope notes.

Update both plans in the same commit for every change of scope, phase or status. Preserve IDs and review translation meaning. Update progress, release history and checklist counts. Run `node --test tests/plans.test.mjs` and `node tools/check-plans.mjs --staged` after staging. Test each independent phase and push it separately to both main branches. Verify remote SHAs, live health and release tags, then report results and pause at major milestones.

**Relationship to Master Build Specifications:**
* **`prompts.md`**: The master build prompt, product vision, business rules, and technical specification.
* **`AGENTS.md` (this file)**: Working conventions, aaPanel/Nginx configuration standards, self-healing database requirements, UI ergonomics, and mandatory verification procedures.

---

## 1. System Identity & Architecture

Creatsify.tech is an elite full-stack digital software studio and agency platform engineered for direct commercial performance.

* **Backend Core:** PHP 8.2+ / 8.4 (strictly typed, zero third-party framework overhead like Laravel or Symfony). Handcrafted, high-velocity MVC engine (`public/index.php` -> `Core\App` -> `Core\Router` -> `Core\Database` -> Controllers -> Models -> JSON) powering the staff API (`/api/v1/admin/*`), Agency CRM, WhatsApp Cloud API, Live Chat (`/api/chat/*`), Support Portal (`/api/support`), Contact Engine (`/api/contact`), and the Headless Public JSON API v1 (`App\Controllers\Api\PublicApiController` at `/api/v1/*`).
* **Database Layer:** MySQL 8.0+ / MariaDB via PDO with prepared statements exclusively. Direct execution speed, zero ORM query bloat.
* **Public frontend** — Use Next.js for the public site and staff desk. Build every page, form, layout and interaction in `frontend/` using the Next.js 15 App Router, React 19 and TypeScript. Reuse components in `frontend/src/components/`. Fluffy's player and assets live in `frontend/public/fluffy/`.
* **PHP boundary** — Keep PHP for backend operations, APIs, form submissions, webhooks, staff access checks, installer, sitemap and backend errors. Do not create public PHP page templates, parallel public page controllers or a PHP fallback for Next.js. Public forms submit to the PHP API.
* **Dual Remote Repositories:**
  - `origin`: `https://github.com/ayan2424/creatsify.tech.git` (Primary)
  - `old-creatsify`: `https://github.com/ayan2424/creatsify.git` (Secondary mirror)
  - All commits must be kept in sync and pushed to both remotes.

---

## 2. Commercial Strategy & Third-Party Marketplaces Rule

> [!IMPORTANT]
> **Zero Third-Party Marketplace Leakage (Codester, Coderobotics, CodeGrape, SellAnyCode):**
> All references, links, mentions, and badges pointing to external marketplaces have been completely eliminated from the codebase. Do NOT introduce or re-add any external marketplace links.

### Commercial Software Sales via Gumroad:
* All white-label commercial software scripts (Cheetah Courier Enterprise, Cheetah Driver & Picker Flutter App, RestroMaster POS, ViddMate, SaaSForge) are sold directly through our **Official Gumroad Store**.
* The `projects` database table supports `gumroad_url` and `price` (e.g. `$99`).
* Admin panel allows setting Gumroad URLs and prices per project at `/admin/projects`.
* Public project cards on `/portfolio` and case studies on `/portfolio/{slug}` feature direct **"Buy License on Gumroad ($XX)"** buttons alongside live demos.

---

## 3. In-House Script Support Portal (`/support`)

Creatsify provides direct, first-party technical support for buyers of our Gumroad white-label scripts:

* Next.js renders `GET /support` through `frontend/src/app/(site)/support/page.tsx` and `frontend/src/components/support/SupportClient.tsx`.
* PHP handles `POST /api/support` in `App\Controllers\SupportController`. The older `POST /support` remains available for existing forms.
* **Automated Agency CRM Integration:**
  1. Locates or creates client in `crm_clients` (source set to `"Gumroad Direct Store"`).
  2. Generates ticket number (`TCK-XXXX`) and inserts into `crm_tickets` with category `script_support`, priority, license/order verification, and server diagnostics.
  3. Dispatches notifications across channels:
     - In-App database notification in `notifications` table.
     - Instant real-time WhatsApp alert to the founder's phone via `NotificationDispatcher`.
* **Self-Service aaPanel Helpdesk:** The support portal embeds direct troubleshooting guidance for aaPanel Nginx URL rewrites and common PHP extension configurations.

---

## 4. Multi-Tenant Agency & Team Management System

Creatsify operates as both a software studio and a multi-creator agency. Maintain strict separation between:

1. **Studio Core Projects (`projects` table / `/portfolio`):**
   - Commercial SaaS platforms, courier backbones, and white-label scripts.
2. **Agency Creators & Team Portfolios (`team` table / `/team` & `/team/{slug}`):**
   - Individual portfolios for workers/team members (e.g., thumbnail designers, AI video specialists, frontend engineers).
   - Managed via `/admin/team` with bio, skills, roles, avatar, social channels, and dedicated showcase items.
3. **Agency Services (`services` table / `/services`):**
   - Categorized capabilities (AI Video Ads, High-CTR Thumbnails, WordPress/WooCommerce, Custom PHP/Flutter development).

---

## 5. Server Configuration & aaPanel / Nginx Standards

> [!CAUTION]
> **CRITICAL aaPanel Nginx URL Rewrite Rules:**
> When configuring aaPanel's site **URL rewrite** box, remember that aaPanel automatically places the box contents INSIDE an existing `server { ... }` block and inherits global Nginx settings.

### What is STRICTLY FORBIDDEN in aaPanel URL Rewrite:
1. **NO outer `server { ... }` block** or `listen`/`server_name`/`root`/`index` directives (causes `"server" directive is not allowed here` crash).
2. **NO `gzip on;`** (causes duplicate directive error).
3. **NO PHP-FPM blocks (`location ~ \.php$`)** with hardcoded `php8.2-fpm.sock` (server runs PHP 8.4 via aaPanel's internal `enable-php-84.conf`).
4. **NO duplicate static asset caching** (`location ~* \.(jpg|css|js)...`) or `.well-known` blocks.
5. **NO duplicate access/error log paths**.

### Production routing

Follow [INSTALL_GUIDE.md](INSTALL_GUIDE.md) and use [deploy/aapanel-nginx-hybrid.conf](deploy/aapanel-nginx-hybrid.conf) for the existing site. Keep the document root at `public/`. Nginx forwards public pages, /admin, Next.js chunks, fonts and Fluffy to the Node process on `127.0.0.1:3010`. Preserve the PHP routes and static asset locations in that configuration.

Do not route the entire site or public 404s to `index.php`. Verify routing with `node deploy/check-site.mjs <origin>`.

---

## 6. Admin Panel UI & Ergonomics Guidelines

The admin desk (`/admin`) follows a modern, high-craft dark aesthetic:

* **Visual Design:** Dark glassmorphism (`background: var(--adm-surface)`, `backdrop-filter: blur(12px)`), soft indigo/purple gradients, and subtle micro-animations (`transition: all 0.25s cubic-bezier(...)`).
* **Sidebar Specifications:**
  - Slim width: `240px` (avoiding excessive screen real estate).
  - Taller clickable button pills: `42px - 44px` height with `8px - 10px` vertical padding for effortless mouse and touch interaction.
  - Full vertical scrollability: `overflow-y: auto`, smooth scrollbars (`::-webkit-scrollbar`), avoiding any cramped or cut-off navigation items.
* **Metric Cards & Telemetry:** Integrated SVG sparklines, live badges, and real-time visitor telemetry.

---

## 7. Self-Healing Database Migrations

To prevent production server downtime on aaPanel/XAMPP:

* All model enhancements that rely on new columns or altered types MUST include self-healing schema checks:
  ```php
  // Example from App\Models\Project
  public static function ensureColumnsExist(): void
  {
      static $checked = false;
      if ($checked) return;
      $checked = true;
      try {
          db()->query("SELECT `gumroad_url`, `price` FROM `projects` LIMIT 1");
      } catch (\Throwable $e) {
          try {
              db()->query("ALTER TABLE `projects` 
                  ADD COLUMN `gumroad_url` VARCHAR(255) NULL AFTER `live_url`, 
                  ADD COLUMN `price` VARCHAR(50) NULL DEFAULT '$99' AFTER `gumroad_url`");
          } catch (\Throwable $e2) {}
      }
  }
  ```
* Always use `db()->query(...)` (not `execute()`, which does not exist in `Core\Database`).

---

## 8. Omnichannel Communication System

* **In-House Live Chat:** `/api/chat/*` endpoints with automated intelligent fallback bot and human handoff alert.
* **WhatsApp Cloud API v21.0:** Bidirectional webhook handshake and receiver at `/api/webhooks/whatsapp`.
* **Multi-Channel Dispatcher:** `App\Helpers\NotificationDispatcher` coordinates in-app database alerts (`notifications`), WhatsApp admin notifications, and SMTP emails.

---

## 9. Security & Hard Guardrails

1. **Prepared Statements Only:** Never concatenate unescaped input into SQL strings. Always use PDO parameter binding.
2. **Output Escaping:** Always wrap dynamic output in `e(...)` or `htmlspecialchars(...)`.
3. **CSRF & Honeypots:** Every public state-changing form must include `csrf_field()` and the hidden `_hp_check` honeypot.
4. **URL & Asset Generation:** Always use `url('/path')` and `asset('path')` helpers to ensure full portability across subdirectory hosting (e.g. `localhost/creatsify`) and root domain hosting (`creatsify.tech`).
5. **No Blind Scaffolding:** Do not create unused folders, dummy stubs, or speculative files. Build what is needed and verify it end-to-end.

---

## 10. Pre-Flight Verification Checklist

Before marking any task complete:
1. `php -l <file>` on all touched and created PHP files (0 syntax errors).
2. Verify asset paths visually or via HTTP request check.
3. Test route resolution and database operations end-to-end.
4. Commit with descriptive semantic commit messages (`feat:`, `fix:`, `refactor:`, `chore:`).
5. Push to both remotes: `git push origin main; git push old-creatsify main`.

---

## 11. Frontend Design Quality & Anti-Clutter Rules

> [!CAUTION]
> Apply these rules to public Next.js pages, shared components, CSS and Three.js scenes. Follow section 6 for the Next.js admin desk.

### A. Typography Discipline

* **`Sora`** is strictly a **display / heading font** — use it ONLY on `h1`–`h4`, `.om-sec-heading`, `.om-hero-headline`, `.ag-pkg-tier`, `.ag-pkg-price`, `.om-prod-title`, and navigation brand text.
* **`Plus Jakarta Sans`** is the **body text font** — apply it to `body`, all `<p>` paragraphs, form labels, input fields, table cells, breadcrumbs, tooltips, card descriptions, footer text, and every other UI copy that is NOT a heading.
* **Never** set `font-family: 'Sora'` on `body`, `*`, or any broad reset selector. At small sizes Sora renders thin and uneven on Windows ClearType displays.
* `JetBrains Mono` remains reserved for `<code>`, `<pre>`, terminal output, and monospaced contexts only.

### B. Section Heading Length

* Every section heading (`h2.om-sec-heading` or equivalent) MUST be **2–4 words** (e.g., "Selected work", "Simple pricing", "How we work"). Maximum 5 words — no exceptions.
* Headings must **never wrap to a second line** on a 1280px desktop viewport.
* Subtext / taglines below headings must be a **single concise sentence under 15 words**.
* Study reference: Apple, Linear, Vercel, Raycast — none use 7–8 word section headings.

### C. 3D Model Presentation (WebGL / Three.js / React Three Fiber)

1. **No Containers:** 3D models (Neko robot or any future asset) MUST float directly in open layout space with a **transparent `<canvas>` background (`alpha: true`)**. NEVER wrap a 3D canvas inside:
   - A bordered circle or pill shape
   - A rounded-corner thumbnail box
   - A radial-gradient or conic-gradient container
   - Any visible frame, card, or decorative border

   The 3D model IS the visual — it needs no container.

2. **Visor / OLED Material Fidelity:** The Neko visor material must remain deep obsidian black (`#000000` to `#0a0a0a`) in both light and dark themes. Set `envMapIntensity ≤ 0.3` on glossy dark surfaces to prevent cyan/white glare patches.

3. **Orbital Ring Positioning:** Any ring, arc, or orbital element around a 3D character must be positioned at a tilted Saturn-style angle that does **NOT** cross over the character's face or visor. Test visually from the default camera angle before shipping.

4. **Small Canvas Rendering (< 100px):** Always enable full antialiasing (`antialias: true`). Use higher-contrast, thicker dot/ring materials so elements remain legible and don't appear jagged or pixelated at chatbot-icon sizes.

### D. Anti-Clutter: Every Element Must Earn Its Place

> [!IMPORTANT]
> If a visible UI element does not serve a clear **functional or informational** purpose, it is clutter. Remove it.

**Specifically BANNED decorative patterns:**
1. Floating badge/tag cards that duplicate information already visible on-screen.
2. Toy animation-mode toolbars or playback controls (unless the section's primary purpose is an animation showcase).
3. Duplicate progress indicators (e.g., a numbered step-rail above cards that already carry numbered badges).
4. Duplicate CTA button groups at both top AND bottom of the same section.
5. Decorative glow/blur blobs placed beneath 3D models or cards with no interactive function.
6. Conic-gradient or rotating rainbow border effects on standard content cards.
7. Rim-light `box-shadow` borders stacked on top of existing card borders (pick ONE elevation method).

### E. Ready-Made Products Grid Balance

* The homepage Ready-Made Software grid must display items in **multiples of 3** on desktop (3-column layout). Never show 5 items in a 3-column grid leaving an asymmetric gap.
* Use `limit={3}` or `limit={6}` when querying products for display. If fewer than 3 products exist, use a single centered row.

### F. General Frontend Hygiene

* **No `scale(0)` entry animations.** Elements must start from an already-visible baseline (e.g., `scale(0.96)` → `scale(1)`) with fast exponential ease-out (`cubic-bezier(0.16, 1, 0.3, 1)`, duration ≤ 250ms).
* **No emoji icons** (🚀, 💡, ⚡) in production UI. All icons must be authentic drawn SVGs (Lucide, Heroicons, or custom) with uniform stroke width.
* **No placeholder images** (`via.placeholder.com`, broken Unsplash URLs, gray boxes). Every image slot must resolve to a real, served asset.
* **Scrollbar styling** must be applied on custom-scrolled containers (`::-webkit-scrollbar` with theme-appropriate track/thumb colors).
