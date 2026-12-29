# P0.7 staff access review

The test run used isolated local accounts and synthetic data. No production account was used. For repeat runs point PHP 8.4 at a disposable local database and use CREATSIFY_LOCAL_TEST=1. Run the PHP suites in separate processes.

| Identity or boundary | Expected result | Local evidence |
| --- | --- | --- |
| Guest | No staff grants. Protected reads require login. Login requires CSRF. | HTTP 401 and 419, session fixture |
| Owner | Can create a scoped role, cannot demote self or delegate restricted owner modules | HTTP role create/remove and rejection checks |
| Admin | Client list allowed. Settings and roles denied. Missing media upload rejected. | HTTP 200, 403 and 422 |
| Editor | Posts allowed. Clients and report exports denied. | HTTP list and export checks |
| Custom | Assigned clients only. No implicit permissions for files or exports. | HTTP and desk list fixtures with reassignment |
| Inactive | Existing sessions revoked. Fresh login denied. | HTTP session and login checks |
| Session | Rotate ID and CSRF, reject revoked, idle, absolute expiry and role changes | HTTP and access-sessions.php |
| Credentials | Argon2id when available, bcrypt fallback, rehash on sign-in, optional MFA, one-use recovery and reset | desk-security.php and local HTTP flow |
| Files | Export tied to owner, module, scope, expiry and current records. CMS assets are public. | access-sessions.php, desk-lists.php and review photo path tests |

Do not store private contracts, license keys or support attachments in the public CMS media library. Reviewers must confirm publication permission. Revoking a review hides it and removes its media references. Remove the media file separately if consent for hosting is withdrawn.

For a deployment check, inspect cookie flags behind HTTPS and verify the same matrix on an isolated staging copy with the production proxy configuration. Do not email reset links or dispatch external messages during a role audit.
