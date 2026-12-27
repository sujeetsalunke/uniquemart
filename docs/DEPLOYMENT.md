
# Deployment & DevOps Topology

## Current audit note — 2026-12-05

Local browser access and the populated MySQL database were available for read-only review. PHPUnit ran with SQLite `:memory:`. Deployment region, production topology, backup automation, restore process, and external email/WhatsApp configuration were not verified. Keep this distinction until a deployment/operations review supplies evidence.


- **Target Cloud Region:** `ap-south-1` (Mumbai, India)
- **Deployment Platform:** Hostinger VPS / AWS EC2 with MySQL 8.0 & Redis
- **Reference:** `docs/8_Implementation_Ready_CRM_Specification.md §4`, `HOSTINGER_DEPLOYMENT_GUIDE.md`

---

## 1. Environments

| Environment    | Purpose                       | URL / Host                           | Database                               |
| -------------- | ----------------------------- | ------------------------------------ | -------------------------------------- |
| **Localhost**  | Local engineering and testing | `http://localhost:8080`              | Local MySQL / SQLite                   |
| **Staging**    | Client UAT & Verification     | `UNKNOWN`                            | `UNKNOWN`                              |
| **Production** | Unique World CRM (Laravel)    | `https://uniqueworld.co.in/`         | Dedicated Hostinger MySQL (`uniqueworld.co.in`) |
| **Production** | Unique World Website (Next.js)| `https://uniqueworldmart.com`        | Headless via `https://uniqueworld.co.in/api/public` |

The production domain is the agreed target. Hostinger database, backup, and deployment details are not yet verified. See [HOSTINGER_DEPLOYMENT.md](HOSTINGER_DEPLOYMENT.md) for the target-only deployment plan and checkpoints. Do not treat the topology below as verified production configuration.


## 2. Server Infrastructure & Topology (verified target facts)

- **Hosting plan:** Hostinger Business shared hosting for the `uniqueworld.co.in` website slot.
- **Web PHP:** PHP 8.3 selected for this website; required Laravel extensions are enabled in hPanel.
- **CLI PHP:** Default `php` is PHP 8.0.30. Use `/opt/alt/php83/usr/bin/php` (PHP 8.3.37) for Artisan and `/opt/alt/php83/usr/bin/php /usr/local/bin/composer2` for Composer 2.9.8.
- **Database, mail, scheduler, backups, and document-root configuration:** `NEEDS CONFIRMATION`.
- **Other websites:** Out of scope for this deployment; do not change shared plan settings.

---

## 3. Build & Deployment Pipeline

The production pipeline is not automated or verified. Prepare and review the release locally, upload only to the `uniqueworld.co.in` site slot, and follow [HOSTINGER_DEPLOYMENT.md](HOSTINGER_DEPLOYMENT.md). Do not run migrations until the dedicated production database has been confirmed and backed up.

---

## 4. Disaster Recovery & Backup SLA (unverified)

- **Recovery Point Objective (RPO):** `UNKNOWN`.
- **Recovery Time Objective (RTO):** `UNKNOWN`.
- **Automated backups and restore tests:** `NEEDS CONFIRMATION` in Hostinger before live CRM data is stored.
