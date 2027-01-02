# Desk table reports

Lists use the authenticated staff APIs. The server selects the permitted rows and columns before filtering, counting, sorting, paging or exporting. Each staff account can save table layouts, up to ten views and the default number of rows per page. Selections apply to the current page only. All matching rows includes subsequent pages.

CSV downloads of 100 records or fewer are prepared immediately. For PDF, Excel and larger reports install the isolated writer packages using Composer on PHP 8.4 with GD, mbstring, ZIP and XML enabled. Run from the repository root.

```sh
composer install --working-dir=tools/exports --no-dev --prefer-dist --no-interaction
```

In aaPanel add a cron task every minute using your PHP 8.4 CLI and the absolute path to the checkout.

```sh
/www/server/php/84/bin/php /path/to/creatsify/tools/desk-exports.php
```

Run it as the site user. Keep storage/desk-exports private and writable by both PHP runtimes. Never expose this directory through the web server. Exclude the temporary reports from backups. Export history is available from the Export dialog in each table. Reports expire after 24 hours and the worker deletes expired files. A report becomes invalid if the matching records or their permissions change. Request a new export in that case. The worker owns temporary report files only.

### aaPanel first build

On the shared PHP 8.4 host the Next prebuild step tries a first-time install from the committed Composer lockfile when the exports vendor directory is absent. It stages files outside the web root, runs no Composer plugins or package scripts and never replaces a pre-existing installation. Check the deployment log and test a PDF. The website can still build when Composer is unavailable. Use the manual install above for missing extensions, upgrades or interrupted installations. Set CREATSIFY_INSTALL_EXPORTS=0 to opt out, or 1 to use the same check on another PHP 8.4 deployment.
