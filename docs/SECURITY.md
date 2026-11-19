
# Security Architecture & Compliance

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
