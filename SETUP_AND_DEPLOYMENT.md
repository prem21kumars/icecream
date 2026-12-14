# Mountain Enterprises Ice Cream BMS – Installation & Deployment Guide

## 1. System Requirements

- **Operating System:** Windows 10/11 or Windows Server (or Linux)
- **PHP Version:** PHP 8.2 or 8.3+ with `pdo_mysql`, `json`, `mbstring` extensions enabled.
- **Database Server:** MySQL 8.0+ or MariaDB 10.4+
- **Frontend Runtime:** Node.js 18+ (for development/building)

---

## 2. Database Configuration & Import

### A. Automatic Port Detection
The backend database connection handler (`backend/config/database.php`) automatically checks your configured ports in sequence:
1. `DB_PORT` environment variable (if specified)
2. Port `3307` (XAMPP default MySQL port)
3. Port `3306` (Standard / WAMP MySQL port)
4. Port `8080` (Configured legacy port)

### B. Import Schema and Initial Data
Import `backend/database.sql` into MySQL:

#### Using MySQL Command Line:
```bash
mysql -u root -p -P 3307 < backend/database.sql
```
*(If on port 3306, replace `-P 3307` with `-P 3306`)*

#### Using phpMyAdmin / Adminer / DBeaver:
1. Open phpMyAdmin (`http://localhost/phpmyadmin` or `http://localhost:8080/phpmyadmin`).
2. Create database `icecream` (utf8mb4_unicode_ci).
3. Click **Import** -> Choose file `backend/database.sql` -> Click **Go**.

---

## 3. Running Backend Locally

### Quick Start (Windows)
Double-click:
`start-backend.bat`

Or run in PowerShell / Command Prompt:
```bash
php -S 127.0.0.1:8000 backend/router.php
```
The backend API is instantly accessible at:
`http://localhost:8000/api`

---

## 4. Running Complete Application (Frontend + Backend)

### Quick Start (Windows)
Double-click:
`start-app.bat`

This will:
1. Launch the PHP backend server on `http://127.0.0.1:8000`
2. Start the Vite React development server on `http://localhost:5173/icecream/`
3. Automatically open your browser to the application dashboard.

---

## 5. Production Deployment (Apache / XAMPP / WAMP / Windows Server)

### Option A: Hosting in `htdocs` / `www` as `icecream`
1. Copy or place the project folder in your web root, e.g.:
   `C:/xampp/htdocs/icecream/` or `C:/wamp64/www/icecream/`
2. Run `npm run build` to compile the production frontend into `dist/`.
3. In `httpd.conf` ensure `mod_rewrite` is enabled:
   ```apache
   LoadModule rewrite_module modules/mod_rewrite.so
   ```
4. Access the application directly at:
   `http://localhost/icecream/dist/` or your configured VirtualHost domain.

---

## 6. Verification Checklist

- [x] Database `icecream` created with all 34 tables.
- [x] Seed data populated (Mountain enterprises company profile, customers, vendors, recipes, flagship invoice `ME/INV/26-27/0340`).
- [x] PHP PDO connection verified and active.
- [x] REST API endpoints responding on `http://127.0.0.1:8000/api/`.
- [x] Frontend services integrated with `apiRequest` and communicating with PHP backend.
- [x] Form submission, edits, deletes, and searches working with database records.
- [x] Production build passes with 0 errors (`npm run build`).
