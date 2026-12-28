# Changelog

## 1.0.2

- No database migration is required. Behind a reverse proxy, configure `TRUSTED_PROXIES` as described in [INSTALLATION.md](INSTALLATION.md).
- Update egulias/email-validator to 4.0.7 and league/commonmark to 2.12.0 for security fixes.
- Remove obsolete 1.0.0-rc.2 ZIP and checksum downloads. Correct the application version and add PHP 8.2 and 8.3 CI for the 1.0.x branch.

- Reject invalid public and admin medicine filters with HTTP 422 before querying or rendering the list.

- Respect client addresses only from configured proxy IPs and CIDRs. Apply separate login limits per email and IP pair and per IP.

- Revoke other administrator sessions on password changes. Keep the current login and preserve other sessions after profile-only edits. Sessions created before this update require one new login.

## 1.0.1

- Open Expiry & Low Stock in a dedicated admin page with filters for stock and expiry alerts. The dashboard low-stock card opens the filtered list.
- Open Categories from the public header and footer. Each category shows its published medicine count and links to the filtered catalogue.
- Cover access control, expiry boundaries and private catalogue records with regression tests. No database migrations are required.

## 1.0.0

- Serve the individual pharmacy at the root and redirect the legacy pharmacy URL. Keep catalogue, staff, licence and contact visibility under administrator control.
- Refine the mobile storefront, search, inventory screens, dashboard, light and dark themes and seven-step installer.
- Require a session-specific, short-lived hosting approval file throughout setup. Block ambiguous approvals and protect installation completion against concurrent requests.
- Extend automated coverage for setup, private records, navigation and publication rules.
- Keep production hosting, Firefox and Safari verification pending. Legacy archive parity and standalone HTTP security headers remain open acceptance failures.

## 1.0.0-rc.2

- Apply cookie security after proxy processing, trust only configured proxy addresses for the forwarded scheme and preserve loopback HTTP.
- Detect partial schemas, record the install stage and block retries until manual recovery. Preserve the final encrypted lock.
- Enforce the existing DECIMAL(8,2) price range on forms and CSV. No existing values or tables require conversion.
- Check backup structure before replacement and restrict uploaded file extensions and storage paths.
- Expand regression tests, disaster recovery instructions and release archive checks.

## 1.0.0-rc.1

Initial Laravel 12 release candidate with browser setup, a single administrator, pharmacy records, inventory ledger, CSV, Classic Medical, QR posters, SEO controls, encrypted pharmacy snapshots and deployment guides.
