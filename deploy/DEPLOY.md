# Server Deployment Guide (Docker + Nginx + Jenkins)

## 1. Quick Start with Docker & Nginx

1. Copy `.env.example` to `.env` and set strong passwords:
   ```bash
   cp .env.example .env
   ```
2. Start the stack (`app` PHP-FPM + `nginx` + `mysql`):
   ```bash
   docker compose up -d --build
   ```
3. Verify the API is online:
   ```bash
   curl http://localhost:8003/api
   ```
   Expected response includes `"status":"ONLINE"`.

> **Note:** On first boot, MySQL automatically imports `database.sql` via `/docker-entrypoint-initdb.d/01-database.sql`.

---

## 2. Jenkins CI/CD Setup

The included `Jenkinsfile` runs:
1. **Checkout** from SCM
2. **PHP Syntax Lint** (`php -l` on all `.php` files using `php:8.2-cli-alpine`)
3. **Build Docker Image**
4. **Deploy** (`docker-local` on the Jenkins server, or `docker-ssh` to a remote Linux server)
5. **Health Check** (`GET /api` expecting `"status":"ONLINE"`)

### Required Jenkins Credentials
1. **`icecream-backend-env`** (*Secret file*): Upload your production `.env` file.
2. **`deploy-ssh-key`** (*SSH Username with private key*, only needed for `docker-ssh` mode): Private key with SSH access to `REMOTE_USER@REMOTE_HOST`.

### Required Jenkins Plugins / Tools
- Docker & Docker Compose v2 on the Jenkins agent (and target server if using `docker-ssh`)
- *SSH Agent* plugin (if using `docker-ssh`)

---

## 3. Bare-Metal Ubuntu / Debian Setup (Without Docker)

If you prefer running Nginx + PHP-FPM directly on the server:
1. Install packages:
   ```bash
   sudo apt update
   sudo apt install -y nginx php8.2-fpm php8.2-mysql php8.2-mbstring php8.2-curl
   ```
2. Copy backend files to `/var/www/icecream-backend` and set permissions:
   ```bash
   sudo chown -R www-data:www-data /var/www/icecream-backend
   sudo chmod -R 775 /var/www/icecream-backend/logs /var/www/icecream-backend/uploads
   ```
3. Configure Nginx using `deploy/nginx/icecream-api.conf`:
   ```bash
   sudo cp deploy/nginx/icecream-api.conf /etc/nginx/sites-available/icecream-api
   sudo ln -s /etc/nginx/sites-available/icecream-api /etc/nginx/sites-enabled/
   sudo nginx -t && sudo systemctl reload nginx
   ```
4. Pass `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` in `/etc/php/8.2/fpm/pool.d/www.conf` (or `fastcgi_param`), then restart `php8.2-fpm`.
5. For HTTPS, run Certbot:
   ```bash
   sudo apt install -y certbot python3-certbot-nginx
   sudo certbot --nginx -d api.yourdomain.com
   ```
