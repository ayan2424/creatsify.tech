# Studio desk workflows

## Inquiries

Search by name, email, company or project. Stage and owner filters also apply to the CSV, including records beyond the current page. The browser remembers one saved stage, owner and archive view per staff account. It does not store the search text. Treat downloaded CSVs as client data.

Select individual rows or the current page, then choose an active admin or Unassign. Closed or converted inquiries are skipped. Refresh records that changed while you were editing. Each successful change adds an entry to the inquiry history.

Open the contact name for details. New inquiries can enter discussion or close. Reopen closed inquiries through discussion. Convert through the CRM action so a client exists. The original budget text stays in the CRM note. Only an unambiguous numeric amount populates the USD deal value automatically.

Archive removes inquiries from regular views. Use Archive and Restore to recover them. This applies to future actions only. Previously deleted records require a database backup.

## Traffic and publishing

Analytics uses first-touch sessions with a 30-minute inactivity cutoff. Direct inquiries count toward conversion even if the visitor skipped the guided path. Charts group sessions by start date. Tracking starts after deployment. The five-minute count follows the selected filters.

Use the homepage editor to preview desktop and mobile drafts. Publishing updates the Next.js page after its cache refresh, normally within about a minute. To roll back, load a prior revision, preview it and publish it again.

## Deployment checks

Deploy the PHP and Next.js changes together. Use the existing PHP site database and back it up before upgrading. No reset or reinstall is required. The PHP account needs CREATE and ALTER for additive migrations. Rebuild and restart the Next.js process. Verify public pages, the desk, and the API through the same hostname. See [messaging](messaging.md) for optional provider and worker setup.
