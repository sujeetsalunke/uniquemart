
# Deployment & DevOps Topology


- **Target Cloud Region:** `ap-south-1` (Mumbai, India)
- **Deployment Platform:** Hostinger VPS / AWS EC2 with MySQL 8.0 & Redis
- **Reference:** `docs/8_Implementation_Ready_CRM_Specification.md §4`, `HOSTINGER_DEPLOYMENT_GUIDE.md`

---

## 1. Environments

| Environment    | Purpose                       | URL / Host                           | Database                               |
| -------------- | ----------------------------- | ------------------------------------ | -------------------------------------- |
| **Localhost**  | Local engineering and testing | `http://localhost:8080`              | Local MySQL / SQLite                   |
| **Staging**    | Client UAT & Verification     | `https://staging-crm.uniquemart.com` | Staging MySQL 8.0 (anonymized data)    |
| **Production** | Live enterprise operations    | `https://crm.uniquemart.com`         | Production Managed MySQL 8.0 with PITR |


## 2. Server Infrastructure & Topology

- **Web Server:** Nginx reverse proxy terminating TLS (Let's Encrypt / Cloudflare SSL).
- **Application Engine:** PHP 8.3 FPM.
- **Queue Workers:** Dedicated Supervisor worker daemon running `php artisan queue:work redis --sleep=3 --tries=3`.
- **Scheduler:** Linux Cron executing `php artisan schedule:run` every minute (SLA breaches, follow-up notifications).
- **Cache & Session:** Redis 7.x.

---

## 3. Build & Deployment Pipeline


```mermaid
flowchart LR
    Push["Git Push to main"] --> CI["GitHub Actions Runner"]
    CI --> Lint["Pint Style Check"]
    CI --> Test["PHPUnit Feature Tests"]
    CI --> Build["Vite Compile Assets<br/>(npm run build)"]
    Build --> Deploy["Deploy via SSH / SCP"]
    Deploy --> Migrate["php artisan migrate --force"]
    Deploy --> Cache["php artisan config:cache<br/>php artisan route:cache"]
    Cache --> Restart["Reload PHP-FPM & Supervisor"]
```

### Deployment Commands:

```bash
# 1. Pull latest code
git pull origin main

# 2. Install production dependencies
composer install --no-dev --optimize-autoloader

# 3. Compile frontend bundle
npm ci
npm run build

# 4. Migrate database
php artisan migrate --force

# 5. Optimize caches
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 6. Restart queue workers
php artisan queue:restart
```

---

## 4. Disaster Recovery & Backup SLA

- **Recovery Point Objective (RPO):** $\le$ 1 hour (via automated hourly binary log / database snapshots).
- **Recovery Time Objective (RTO):** $\le$ 4 hours.
- **Restore Testing:** Quarterly scheduled restore rehearsals onto staging.
