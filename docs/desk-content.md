# Publishing from the staff desk

The CMS pages use Next.js at the existing admin URLs. Their read and write handlers live under `/api/v1/admin/cms/{section}`. The underlying PHP models remain the source of truth.

**Homepage.** Load the public layout or a recent revision. Adjust the section headings and order. Use the arrows to reorder without dragging. Hero stays first, contact last and services before work. Preview sends the unsaved layout only to the embedded homepage on the same origin. Save a draft to keep it private, or publish to update the homepage after its cache refresh. Another editor's newer revision blocks a stale save.

**Content.** Editing a live record requires Edit and Publish. Projects and member portfolios are always public records. Services, posts, packages and team profiles can be saved inactive. Team profiles can contain their own portfolio items. Staff links belong in Users, which is restricted to owners. Deactivate a linked team profile to preserve assignment history.

**Uploads.** Set PHP and Nginx request limits above 20 MiB and enable PHP fileinfo. The media library accepts matching JPEG, PNG, GIF, WebP, ICO, PDF and MP4 files up to 20 MiB. Files are public, so keep private documents and credentials out of the library. Use controlled deployment for SVG brand files. Copy a media path from its detail dialog or upload an image in the relevant form.

**Moderation.** Opening a submitted review shows its message and rating. Publishing access enables approval, rejection, returning to pending and homepage featuring. Delete is a separate permission.
