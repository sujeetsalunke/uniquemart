# Hostinger Deployment Plan — Unique World CRM

**Target:** `https://uniqueworld.co.in` at the domain root.  
**Hosting:** Hostinger Business shared plan.  
**Status:** Live on `https://uniqueworld.co.in`; apex DNS points to Hostinger; CRM login and basic HTTP security checks passed. Detailed post-cutover verification is recorded below.

## Live cutover and verification — 2026-12-08

- GoDaddy apex `A @` resolves to Hostinger `82.112.239.74`. DNS nameservers and the other domain records were left unchanged. `www` resolves as a CNAME to the apex.
- Only the Hostinger website slot for `uniqueworld.co.in` was changed. The app release and `.env` remain outside `public_html`; the original root `default.php` was backed up to `crm/backups/hostinger-default.php-20261208` and left in place.
- A target-only front controller and `.htaccess` route requests to the Laravel release. Public build assets were copied to this document root. A stale Vite `public/hot` marker was moved to `crm/backups/vite-hot-20261208` so production uses the compiled manifest.
- Browser verification: `https://uniqueworld.co.in/login` rendered the CRM login page. HTTP `http://uniqueworld.co.in/` returned `301` to HTTPS; HTTPS login returned `200`.
- HTTPS headers included HSTS, `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, and `Referrer-Policy: strict-origin-when-cross-origin`. Laravel session cookies were marked `Secure`, `HttpOnly` (session cookie), and `SameSite=Lax`.
- Targeted exposure probes returned `403` for `/.env`, `/storage/test.txt`, and `/crm/releases/20261208/.env`; `/vendor/autoload.php` returned `404`. These probes cover only the named paths and do not replace a full penetration test.
- `/storage` is intentionally denied at the web root pending a secure authenticated document-download route. Existing CRM file links that depend on direct `/storage/...` access will not work until that route is implemented.
- Rollback material remains in the domain-scoped backup directory. No other Hostinger website or shared hosting setting was changed.

## Scope and safety boundary

- Work only in the Hostinger website slot for `uniqueworld.co.in`.
- Leave every other website, shared hosting setting, billing setting, and `uniqueworldmart.com` untouched.
- Preserve the existing GoDaddy nameservers, `www` CNAME, MX records, and TXT records. At cutover, update only the root `@` A record, and only after the application is reviewed on a temporary preview URL.
- Do not move, rename, overwrite, or symlink an existing `public_html` until its exact target path and contents have been inspected and backed up. Keep a reversible backup in this domain's own directory.
- Never upload `.env`, `.git`, `node_modules`, local databases, or development dependencies. Never seed sample business records in production.
- Before DNS cutover, record the existing root `@` A value and TTL so it can be restored.

## Verified preparation

- The exact target document root is `/home/<Hostinger account>/domains/uniqueworld.co.in/public_html`. It currently contains Hostinger's `default.php` (41.6 KB, mode `0644`); preserve a copy before changing anything there.
- The target website's web PHP is set to 8.3. The default shell `php` and `composer2` use PHP 8.0.30, while `/opt/alt/php83/usr/bin/php` reports PHP 8.3.37 and `/opt/alt/php83/usr/bin/php /usr/local/bin/composer2 --version` reports Composer 2.9.8. Use the version-specific binary for Laravel commands. Hostinger explains this web/CLI difference in its [Composer version guidance](https://www.hostinger.com/support/5792082-how-to-solve-common-composer-issues-at-hostinger/).
- hPanel shows `pdo`, `nd_pdo_mysql`, `mysqlnd`, `mbstring`, `fileinfo`, `gd`, `zip`, `curl`, and `intl` enabled for this target website. Recheck after deployment if its PHP configuration changes.
- The shared plan has 21 websites and inode use was 78% at review. Keep the release small and do not alter shared settings.
- The private application directory is `/home/<Hostinger account>/domains/uniqueworld.co.in/crm/releases/20261208`, outside `public_html`. The dedicated database, database user, and domain preview URL are still `NEEDS CONFIRMATION`.

## Current staged release

- The archive is extracted under `domains/uniqueworld.co.in/crm/releases/20261208`; Composer production dependencies were installed using PHP 8.3.
- The owner has filled the DB fields in the production `.env`; secret values are not copied into documentation. It has `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://uniqueworld.co.in`, `DB_CONNECTION=mysql`, and mode `0600`. `APP_KEY` is set (verified without displaying its value). The owner confirmed the database is CRM-only and backed up. Before migration, read-only `php artisan db:show` connected and reported zero tables. The original 21 migrations and production bootstrap completed. After `system:verify` identified that Laravel's configured database session driver had no `sessions` table, the owner-approved release received `2026_12_08_000001_create_sessions_table`; `/opt/alt/php83/usr/bin/php artisan migrate --force` applied it successfully, bringing the total to 22.
- `/opt/alt/php83/usr/bin/php artisan system:go-live-check` passed: APP_KEY present, required runtime/cache directories writable, MySQL reachable, all 22 migrations applied with 0 pending, and production debug policy verified. `system:verify` initially failed on the missing session table; after that migration, it failed because the release correctly omitted `resources/js` while the language audit expected it. The verifier now skips absent optional source folders, and a subsequent `/opt/alt/php83/usr/bin/php artisan system:verify` completed with all integrity checks passed.
- The owner reports the first administrator is created; no credentials are recorded here. The release archive contains compiled `public/build` assets but omits development-only `resources/js`, as intended by the release plan.
- Laravel runtime directories were created with mode `0775`. `public_html/default.php` remains intact alongside the CRM front controller; its backup is retained under `crm/backups/`.
- The uploaded archive remains in the release directory for now. Remove it after validating the extracted files and before exposing the release.

## Release preparation (local)

1. For the next release, review the exact file list and exclude secrets and unrelated local files.
2. Run `composer install --no-dev --prefer-dist --optimize-autoloader` against the PHP 8.3 platform target.
3. Run `npm ci` and `npm run build`; deploy only the resulting `public/build` assets.
4. Package the Laravel app without `.env`, `.git`, `node_modules`, local database files, or test/dev artifacts.
5. Record a checksum for the release archive and retain it with the release notes.

## Target-only server preparation

1. In hPanel, verify the website selector says `uniqueworld.co.in`; inspect only that website's document root and PHP configuration.
2. Confirm how this Hostinger website can serve Laravel's `public` directory while keeping the application and `.env` outside the document root. Prefer a per-site document-root setting if available. If unavailable, prepare a target-only `public_html` front controller and rewrite configuration that points into the app directory; first preserve `default.php` and test the exact paths on a preview. Do not expose the app root or use a blind `mv public_html` or symlink command.
3. Create a new database and database user dedicated to this CRM, only after reviewing that no existing website uses them. Do not share a database with another domain.
4. Put production environment values in the target app's `.env` through hPanel's file editor or a secure terminal prompt. Do not print or copy secret values into chat, logs, or repository files. Set `APP_ENV=production`, `APP_DEBUG=false`, and `APP_URL=https://uniqueworld.co.in`.
5. Set restrictive file permissions and verify `.env`, `storage`, and source files cannot be fetched over HTTP. Keep only Laravel's `public` directory web-accessible.

## Database and first administrator checkpoint

Before any production migration, show the migration list and confirm the selected database is the new CRM-only database. Take a database backup first. Then run only `php artisan migrate --force`; never run `migrate:fresh` or production sample seeders. Use the explicit PHP 8.3 binary for Artisan, for example `/opt/alt/php83/usr/bin/php artisan migrate --force`.

The production bootstrap may create core roles, permissions, and master data without sample customers or quotations. After the migration review, run `/opt/alt/php83/usr/bin/php artisan db:seed --class=ProductionBootstrapSeeder --force`. The owner reports the first Super Admin was created through the interactive setup. Do not record or share the password. For future recovery, use the documented interactive admin process and never use a default password.

## Preview and security review

Before changing DNS:

- Verify login, password reset delivery, core CRM routes, PDF rendering, file storage, HTTPS, and Laravel's production debug setting on a temporary preview URL or a host-provided preview.
- Check that `.env`, `vendor`, logs, and non-public application paths return no content over HTTP.
- Review response security headers, cookies, session behavior, and upload permissions.
- Confirm mail configuration before relying on password reset links. WhatsApp Cloud API is a separate integration and must not be considered active until configured and verified.
- Confirm backups and a rollback release are available.

## DNS cutover and rollback

Only after the preview is approved, change the GoDaddy root `@` A record to the Hostinger IP shown for this website. Do not change nameservers, `www`, MX, or TXT records. Record the old A value and TTL first. Verify the apex and `www` behavior after propagation. To roll back, restore only the prior root `@` A value; keep the previous release and database backup available.

## Routine release

Use a new versioned release directory within the `uniqueworld.co.in` app path, deploy the reviewed package, switch the site's document root only after confirming the release, and keep the previous release for rollback. Back up before migrations. Apply only forward migrations reviewed for this release. Clear/rebuild Laravel caches after setting environment values. Avoid editing files belonging to other sites or shared hPanel settings.

## Operational items needing confirmation

- Exact `uniqueworld.co.in` document root and current contents.
- Hostinger PHP 8.3 CLI binary, required extensions, and Composer availability.
- Dedicated CRM database creation and backup method.
- Mail provider and sender identity for password resets.
- Hostinger temporary preview capability and target IP address.
- Final DNS cutover timing after preview review.
