# Creatsify component guide

## Public portfolio

Start in `frontend/src/components`. Both the standalone work page and the homepage use the work showcase. Work and reviews use `ui/ServiceFilter.tsx` to render desktop buttons and a mobile select from the same options. Change shared actions in `frontend/src/app/studio.css`. Keep primary buttons fully rounded. Reserve pill labels for useful information.

Use `ui/Fluffy.tsx` for the mascot and `ui/PageFluffy.tsx` for page-specific gestures. Keep the hero hand tracking, inert fallback and reduced-motion behavior together when updating the model. Check the live canvas and poster independently.

## Admin desk

| Feature | Starting point |
| --- | --- |
| Shell | `views/layouts/admin.php` |
| Sidebar, topbar and flash messages | `views/partials/admin/` |
| Create and edit accounts | `views/partials/admin/account-form.php` |
| Login and account password field | `views/partials/admin/password.php` |
| Dashboard indicators and activity | `views/partials/admin/metric.php` and `activity-list.php` |
| Theme, layout and mobile rules | `public/assets/css/desk.css` |
| Navigation and notifications | `public/assets/js/desk.js` |
| Password visibility, mobile lists and filters | `public/assets/js/desk-controls.js` |

Use the existing PHP view partial method and pass the component data explicitly. Escape dynamic text with `e()`. Keep form destinations, CSRF fields and authorization checks intact.

Use `.desk-actions` for wrapping button rows and `.desk-fields` for responsive field groups. Use semantic table headers inside `table.data-table` and wrap the table in `.table-responsive`. The mobile view reads its labels from those headers. Use `.crm-filter-pills` with active links for lists that need a mobile select.

## Verification

Build the public frontend and lint changed PHP files. Verify both themes, keyboard focus, Escape and reduced motion. Check narrow widths starting at 320px, tablet layout and desktop. Check empty and populated records. Use local test data for form submissions.
