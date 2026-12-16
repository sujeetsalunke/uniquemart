# 360° Website Security Architecture (`uniqueworldmart.com` ↔ `uniqueworldstore.in`)

> **Skills Applied:** `security-auditor`, `differential-review`  
> **Scope:** End-to-end security controls covering Next.js Storefront, BFF Proxy, Laravel CRM Public APIs, File Uploads, Anti-Bot, XSS, and Dependency Hygiene.

---

## 1. API & Secret Isolation
1. **BFF Token Proxy:** `WEBSITE_API_TOKEN` is stored exclusively on the Next.js server (`process.env.CRM_API_TOKEN`). Browser JS never calls `uniqueworldstore.in/api/public/*` with tokens.
2. **Fail-Closed Token Middleware (`VerifyWebsiteToken`):** Uses `hash_equals()`. In `APP_ENV=production`, an empty `WEBSITE_API_TOKEN` aborts with HTTP `503` (never accepts empty tokens).
3. **CORS Lockdown (`config/cors.php`):** Restricts cross-origin access to `https://uniqueworldmart.com` and local dev origin.
4. **ISR Revalidation Secret (`/api/revalidate`):** Protected via dedicated `REVALIDATE_SECRET` using `hash_equals()`.

## 2. Public Form, Anti-Bot & Brute-Force Defense
5. **Multi-Layer Anti-Spam (`POST /api/quote`):**
   - Hidden Honeypot (`website_url_hp` must be empty)
   - Minimum Time-Trap (`>= 2000ms` between page load and submit)
   - Rate Limiting: `website-lead` (`10 req/min` per IP), `website-track` (`10 req/min` per IP), `website-read` (`120 req/min` per IP).
6. **BFF Origin / CSRF Guard:** Next.js `POST /api/quote` and `POST /api/track` verify `Origin` / `Referer` header matches `NEXT_PUBLIC_SITE_URL` (`403` on mismatch).
7. **Order Tracker Enumeration Guard (`POST /api/public/track-status`):** Requires exact `reference_number` + full 10-digit normalized `phone` match; returns generic `404` on mismatch; never exposes prices, margins, or full PII.

## 3. File Upload & XSS Prevention
8. **Public `logo_file` Upload Hardening:**
   - **No `.svg` allowed** on anonymous public uploads (prevents Stored XSS via embedded `<script>`). Allowed only: `png, jpg, jpeg, webp, pdf` (`<= 5MB`).
   - Verified via actual MIME / magic bytes, stored under UUID filename in `storage/app/public/leads/{id}/attachments`.
9. **CMS HTML Sanitization:** `web_city_pages.intro_html` and `web_blogs.body_html` are sanitized via `isomorphic-dompurify` in Next.js before rendering.
10. **CRM API Middleware:** Apply `SecurityHeadersMiddleware` & `InputSanitizationMiddleware` to `routes/api.php`; ensure `APP_DEBUG=false` suppresses stack traces in production.

## 4. Next.js Hardening & Supply Chain
11. **Next.js Security Headers & CSP (`next.config.ts`):** `Strict-Transport-Security`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, and strict `Content-Security-Policy`.
12. **Dependency & Secret Audits:** Mandatory `composer audit` (CRM) and `npm audit --audit-level=high` (Next.js) plus secret-leak scan before Hostinger deployment.
