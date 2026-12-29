# Search and app settings

Use **CMS → SEO & PWA**. Page metadata covers public routes, published journal entries and portfolio projects. Clear an override to use the original title or description again. Per-page controls include an existing local share image, image alt text, canonical, indexing, following links and a temporary internal redirect. The homepage cannot redirect. The sitemap excludes canonical aliases, redirected pages and pages marked noindex. Drafts and staff records are excluded.

Use matching HTTPS origins for PHP APP_URL and NEXT_PUBLIC_SITE_URL. Keep the existing robots file's sitemap URL synchronized if the site moves. Next.js revalidates metadata on traffic after 60 seconds. The site check fetches public pages from this origin without credentials. It flags metadata omissions, duplicate titles and images missing alt attributes in server HTML. It does not submit pages to search engines or run a full external link crawl.

**App settings** controls custom installation prompts for the public site and the staff desk. It does not block installation from browser menus. Search verification and the Studio installation prompt require Super Admin. On browsers that expose an install event, use Install Creatsify or Install Studio. On iOS use Share and Add to Home Screen.

## Deployment checks

* Serve /site.webmanifest from the existing public directory. Serve /studio.webmanifest, /studio-sw.js and /offline.html from Next.js. Do not route these requests to PHP application templates.
* Verify the two manifests have different IDs and launch paths. Both require HTTPS or localhost. Keep the service worker script at the root with short caching.
* Load a page twice, go offline and navigate. The offline message should appear. Reconnect and choose Try again.
* Inspect Cache Storage. Only the offline notice, static Next assets and local fonts are eligible. Never cache authenticated pages, uploads, API data, exports or form submissions.
* When the offline file changes, update the cache version in studio-sw.js. Reload to update only after saving open work.

## Integrations

Use Settings to configure sender credentials. Fields show saved status without returning existing secret values. When the SMTP host changes, re-enter the password. To change a Twilio SID, provide its matching token. Test email is an explicit send requiring confirmation. Check the provider dashboard to verify delivery. Integrations displays configuration status, recent channel activity and staff queue health. Only paused jobs can be resumed. Custom code is stored for compatibility and is never injected into the Next site.
