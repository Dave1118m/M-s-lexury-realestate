# Hawassa Luxury Real Estate Portal
## Production Deployment, Maintenance & Disaster Recovery Runbook
**Version:** 2.0  
**Target Environment:** Linux (Ubuntu 22.04 / Debian 12 / RHEL 9) or Windows Server (AMPPS / IIS / Apache 2.4)  
**Database:** MySQL 8.0+ / MariaDB 10.6+  
**PHP Runtime:** PHP 8.2 or 8.3 with PDO, OpenSSL, cURL, GD, and zlib

---

## 1. Production Architecture Overview

```mermaid
flowchart TD
    Client["HTTPS Client Browser / Mobile"] --> WAF["Cloudflare / Reverse Proxy (SSL Termination)"]
    WAF --> Apache["Apache 2.4 Web Server (.htaccess Hardened)"]
    Apache --> PHP["PHP 8.2+ FastCGI / mod_php"]
    PHP --> MySQL["MySQL 8.0 Database (hawassa_realestate)"]
    PHP --> Storage["Protected File Storage (uploads/ / backups/ / logs/)"]
    Cron["System Cron Daemon"] -->|"Hourly"| ExpireScript["scripts/expire_reservations.php"]
    Cron -->|"Daily at 02:00"| DBBackup["scripts/backup_database.php"]
    Cron -->|"Daily at 03:00"| MediaBackup["scripts/backup_media.php"]
    Monitor["UptimeRobot / Health Monitor"] -->|"Every 5 min"| HealthCheck["/api/health.php"]
```

---

## 2. Environment Configuration (`.env`)

A sample configuration template is maintained in `.env.example`. Create `.env` in the project root:

```env
# Application Environment
APP_ENV=production
APP_DEBUG=false
SITE_URL=https://hawassarealestate.com

# Database Credentials
DB_HOST=127.0.0.1
DB_NAME=hawassa_realestate
DB_USER=hlre_db_user
DB_PASS=YourStrongProductionPasswordHere!
DB_CHARSET=utf8mb4

# Currency Configuration
DEFAULT_CURRENCY=ETB
ETB_USD_RATE=125.0

# SMTP Mail Server (PHPMailer)
SMTP_HOST=mail.hawassarealestate.com
SMTP_PORT=587
SMTP_USER=notifications@hawassarealestate.com
SMTP_PASS=YourStrongSMTPPassword
SMTP_FROM_EMAIL=notifications@hawassarealestate.com
SMTP_FROM_NAME="Hawassa Luxury Real Estate"

# Chapa Payment Gateway
CHAPA_PUBLIC_KEY=CHAPUBK_TEST-xxxxxxxxxxxxxxx
CHAPA_SECRET_KEY=CHASECK_TEST-xxxxxxxxxxxxxxx
CHAPA_WEBHOOK_SECRET=your_hmac_webhook_secret_key
CHAPA_CALLBACK_URL=https://hawassarealestate.com/api/webhook_chapa.php

# Google OAuth 2.0 Credentials
GOOGLE_CLIENT_ID=your_client_id.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=your_google_client_secret
GOOGLE_REDIRECT_URI=https://hawassarealestate.com/pages/oauth_callback.php

# Corporate Office & Escrow Contact Details
ADMIN_EMAIL=info@hawassarealestate.com
ADMIN_PHONE="+251 46 220 8900"
```

> [!CAUTION]
> Ensure that `.env` permissions are set to `600` (`chmod 600 .env`) so it is readable exclusively by the web server process. The root `.htaccess` completely denies direct web access to `.env`.

---

## 3. Web Server Configuration

### Apache VirtualHost Configuration (Ubuntu / Debian)
```apache
<VirtualHost *:80>
    ServerName hawassarealestate.com
    ServerAlias www.hawassarealestate.com
    Redirect permanent / https://hawassarealestate.com/
</VirtualHost>

<VirtualHost *:443>
    ServerName hawassarealestate.com
    ServerAlias www.hawassarealestate.com
    DocumentRoot /var/www/hawassarealestate

    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/hawassarealestate.com/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/hawassarealestate.com/privkey.pem

    <Directory /var/www/hawassarealestate>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    # Disable signature leakage
    ServerSignature Off

    ErrorLog ${APACHE_LOG_DIR}/hlre_error.log
    CustomLog ${APACHE_LOG_DIR}/hlre_access.log combined
</VirtualHost>
```

### Essential Apache Modules
Ensure the following Apache modules are enabled:
```bash
sudo a2enmod rewrite headers deflate expires ssl
sudo systemctl restart apache2
```

---

## 4. File Permissions Matrix

Set appropriate UNIX permissions:
```bash
cd /var/www/hawassarealestate

# Set base directories and files
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;

# Writable directories (uploads, slips, logs, backups)
chmod -R 775 assets/images/uploads
chmod -R 775 assets/images/uploads/slips
chmod -R 775 logs
chmod -R 775 backups

# Secure sensitive configuration
chmod 600 .env
```

---

## 5. Scheduled Automation (Cron Jobs)

Configure the crontab for `www-data` or root (`crontab -e`):

```bash
# 1. Hourly check to expire unverified reservation deposits past 48 hours
0 * * * * /usr/bin/php /var/www/hawassarealestate/scripts/expire_reservations.php >> /var/www/hawassarealestate/logs/cron.log 2>&1

# 2. Daily Database Backup at 02:00 AM (Rolling 7-day compressed retention)
0 2 * * * /usr/bin/php /var/www/hawassarealestate/scripts/backup_database.php >> /var/www/hawassarealestate/logs/cron.log 2>&1

# 3. Daily Media Uploads Backup at 03:00 AM
0 3 * * * /usr/bin/php /var/www/hawassarealestate/scripts/backup_media.php >> /var/www/hawassarealestate/logs/cron.log 2>&1
```

---

## 6. Disaster Recovery & Database Restoration

All automated database dumps are stored as gzip-compressed SQL archives in `backups/db/` (e.g., `db_backup_20261129_024112.sql.gz`).

### Restoring a Backup (CLI)
To restore a snapshot in the event of hardware failure, catastrophic corruption, or server migration:

```bash
# 1. Locate the latest verified backup archive
cd /var/www/hawassarealestate/backups/db
ls -lh

# 2. Decompress and stream directly into MySQL
gunzip < db_backup_20261129_024112.sql.gz | mysql -u hlre_db_user -p hawassa_realestate

# 3. Verify database health endpoint
curl -s https://hawassarealestate.com/api/health.php | grep '"status": "ok"'
```

---

## 7. Health Monitoring & Alerting

The portal provides an active monitoring endpoint at `/api/health.php`.

### Uptime Monitoring Integration
Configure an external monitor (such as **UptimeRobot**, **Pingdom**, or **Better Uptime**):
- **Target URL:** `https://hawassarealestate.com/api/health.php`
- **Interval:** 5 minutes
- **Expected Status Code:** `200 OK`
- **Keyword Check:** `"status": "ok"`
- **Notification Channels:** Instant email, SMS, or Telegram notification to sysadmins if database latency exceeds thresholds or storage capacity drops below 5%.

---

## 8. Troubleshooting Matrix

| Symptom | Probable Cause | Corrective Action |
| :--- | :--- | :--- |
| **503 Service Unavailable on /api/health.php** | MySQL service stopped or credentials changed | Verify MySQL daemon: `systemctl status mysql`. Check `.env` database parameters. |
| **Uploaded deposit slips fail to save** | Permission error on `assets/images/uploads/slips/` | Run `chmod -R 775 assets/images/uploads/slips` and ensure owner is `www-data`. |
| **Sitemap returns 404** | Apache `mod_rewrite` disabled | Enable rewrite module: `a2enmod rewrite` and set `AllowOverride All` in VirtualHost. |
| **Prices display wrong currency symbol** | Session or URL parameter override | Pass `?currency=ETB` or clear cookie `hlre_currency`. |
| **Emails not received** | SMTP credentials or port 587 outbound firewall blocked | Check `logs/php_errors.log`. Ensure port 587 is unblocked on host firewall. |

---

*Runbook maintained by Hawassa Luxury Real Estate PLC DevOps & Engineering Team.*
