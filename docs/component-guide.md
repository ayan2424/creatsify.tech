# Creatsify component guide

## Public portfolio

Start in `frontend/src/components`. Both the standalone work page and the homepage use the work showcase. Work and reviews use `ui/ServiceFilter.tsx` to render desktop buttons and a mobile select from the same options. Change shared actions in `frontend/src/app/studio.css`. Keep primary buttons fully rounded. Reserve pill labels for useful information.

Use `ui/Fluffy.tsx` for the mascot and `ui/PageFluffy.tsx` for page-specific gestures. Keep the hero hand tracking, inert fallback and reduced-motion behavior together when updating the model. Check the live canvas and poster independently.

## Admin desk

Build staff screens in Next.js. The shared components below live in `frontend/src/desk/`.

| Feature | Starting point |
| --- | --- |
| Shell, navigation, session | `Desk.tsx` and `client.ts` |
| Access, accounts and recovery | `Login.tsx`, `Security.tsx`, `Recovery.tsx` |
| Dashboard and reports | `Dashboard.tsx` |
| Dialog, skeleton and retry | `Controls.tsx` |
| Tables, column preferences, paging and exports | `DataTable.tsx` |
| CRM, delivery and conversations | `Operations.tsx` and `Inbox.tsx` |
| Publishing and settings | `Cms.tsx`, `SectionEditor.tsx` and `Settings.tsx` |
| Campaigns, queues and backups | `Growth.tsx` |

Start shared styling in `frontend/src/app/admin/desk.css`. Keep module-specific styles near the component. Use the shared API client, preserve CSRF validation and enforce action and record permissions in PHP even when controls are hidden.

## Verification

Build the public frontend and lint changed PHP files. Verify both themes, keyboard focus, Escape and reduced motion. Check narrow widths starting at 320px, tablet layout and desktop. Check empty and populated records. Use local test data for form submissions.
