
# Security Architecture & Compliance

## Quotation and WhatsApp checks — 2026-12-16

- Public acceptance and quotation sharing require internal approval or `not_required`; expired and rejected quotations cannot be shared. Acceptance rechecks the locked record in the transaction.
- WhatsApp POST callbacks require a known phone number ID and a valid HMAC of the raw body using the company's encrypted Meta App Secret. Unknown IDs, missing secrets and invalid signatures are rejected. Status updates are scoped to that company.
- Only the webhook path is exempt from CSRF. Configure the App Secret and a verify token in Company Settings before enabling callbacks. Legacy plaintext secrets must be saved again through Settings to encrypt them.
- Local tests use fake HTTP responses. Real Meta delivery and callback configuration still require a controlled verification.

## Current security review — 2026-12-08

- Removed the default Super Admin password seed and replaced production bootstrap with roles, permissions, company, and lookup masters only. The first Super Admin is created with `crm:create-admin` using hidden prompts and a 14-character mixed password policy.
- New team users receive a random secret and a password setup link; the reset action now sends a reset link rather than setting a shared default password.
- Focused bootstrap tests passed (4 tests, 17 assertions); full local suite passed (129 tests, 1,038 assertions). Composer and npm lockfile audits returned zero advisories.
- Limits: npm archives could not be fetched, so local `node_modules` still has Vite 8.3.0 although the lockfile selects 8.3.3. The production Hostinger app is not deployed, and its application security has not been externally tested.
- The previous audit note below is a historical snapshot; the reset-to-default-password observation was resolved in the reviewed code.

## Current audit note — 2026-12-05

Admin and Telecaller authentication succeeded in Chrome. The role matrix showed 105 active rules for Super Admin and none for standard roles; runtime access for every role was not tested. The user directory exposes a reset-to-default-password action, which was not invoked. Do not treat the retention, hosting, or compliance statements below as independently verified by this audit. See [`docs/audits/ERP_AUDIT.md`](audits/ERP_AUDIT.md).

- **Framework Standard:** OWASP Top 10 | DPDP Act 2023 Compliance
- **Status:** Verified from Codebase & Specification Review


---

## 1. Authentication & Session Security

1. **Password Policy (NFR §2.4):**
    - Minimum 8 characters, requiring mixed-case letters, numbers, and symbols.
    - Passwords hashed using bcrypt (rounds = 10 on production, 4 on testing).
    - Password reset tokens expire in 30 minutes.
2. **Brute-Force Protection & Lockout:**
    - Monitored via `login_attempts` table.
    - 5 consecutive failed login attempts within 1 minute lock the account/IP for **15 minutes**.
3. **Role-Based Session Idle Timeout (Resolution §2.3):**
    - **Super Admin, Admin, Accountant:** 30 minutes idle timeout.
    - **Telecaller, Sales Rep, Designer, Production, Dispatch:** 8-hour sliding session window (prevents shop-floor abandonment), absolute cap 12 hours.
    - Immediate session revocation upon user deactivation.

---

## 2. Multi-Tenancy & Authorization Security

1. **Logical Tenant Isolation:**
    - Enforced by `App\Traits\TenancyScope`.
    - Automatically injects `WHERE company_id = ?` into all Eloquent queries.
    - Automatically populates `company_id = Auth::user()->company_id` on model creation.
2. **Four-Tier RBAC Scopes:**
    - `'company'`: Access to all tenant records (Owner, Super Admin).
    - `'team'`: Access to self + direct reporting hierarchy (Sales Manager).
    - `'own'`: Access to records assigned to current user only (Telecaller).
    - `'none'`: Explicit deny.

---

## 3. Input Sanitization & Network Hardening

1. **HTTP Security Headers (`SecurityHeadersMiddleware`):**
    - `Strict-Transport-Security: max-age=31536000; includeSubDomains` (HSTS)
    - `X-Content-Type-Options: nosniff`
    - `X-Frame-Options: SAMEORIGIN` (prevents clickjacking)
    - `X-XSS-Protection: 1; mode=block`
    - `Referrer-Policy: strict-origin-when-cross-origin`
2. **Input Sanitization (`InputSanitizationMiddleware`):**
    - Strips dangerous HTML/script tags from incoming string inputs.
    - Eloquent ORM parameterized queries eliminate SQL injection.
3. **File Upload Security:**
    - Strict MIME-type inspection via `finfo` byte inspection (prohibits executable extensions).
    - Max file size: 25 MB per file.
    - Private object storage with presigned URLs; no public direct bucket access.

---

## 4. Regulatory & DPDP Act 2023 Compliance

1. **Data Residency:** Hosted exclusively in AWS/Hostinger Mumbai region (`ap-south-1`).
2. **Audit Logging (`audits` table):**
    - Immutable audit log tracking actor, event, IP address, user agent, old JSON values, and new JSON values for all core entities.
    - Mandatory 24-month retention in primary database, archived up to 7 years.

---

## Email Center

- Center access requires company scope for settings and email viewing plus the Email Center permission. Publishing, automation, dispatch retry and SMTP operations have separate update permissions. Legacy roles without new permission rows inherit the previous settings and email access; explicit rows override it.
- Preview uses synthetic data and sanitized HTML. URLs must use approved variables. Payment URLs and invoice or receipt PDFs are disabled; tracking hosts and customer production stage IDs start empty.
- Authenticated SMTP requires TLS or SSL. Errors are reduced to safe messages. Password setup and reset use the company transport and password broker without storing tokens in email history.
- The worker rechecks source records, recipient preferences and rules before sending. Quotation PDFs also require a current approved quotation and matching fingerprint. Uncertain transport outcomes cannot be retried through the normal action.
- Marketing email requires a verified consent record and a signed HTTPS unsubscribe link. Website opt-in requires a second confirmation. Signed links are removed from email logs; configure web server and proxy access logs to redact query strings. Address hashes depend on the application key; plan a migration before rotating it.
- SMTP acceptance does not confirm delivery. See [operations](EMAIL_CENTER_OPERATIONS.md) for recovery and rollout.
