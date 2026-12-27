# Deploying Well Stay Get Aways to GoDaddy cPanel (Git Version Control + MySQL)

This project is pre-configured for **Single-Domain GoDaddy Shared Hosting** (`https://wellstaygetaway.com/`):

- `https://wellstaygetaway.com/` — **Vue.js Public Storefront** (pre-compiled into `backend/public/spa/`, so **no Node.js is required on GoDaddy**)
- `https://wellstaygetaway.com/admin` — **Laravel Admin Portal**
- `https://wellstaygetaway.com/api/*` — **Laravel REST API**
- `https://wellstaygetaway.com/ical/properties/{slug}/{token}.ics` — **Unified Outbound iCal Export Feeds** for Airbnb, Agoda, Booking.com, Expedia, Trip.com & Vrbo

---

## Step 1: Set PHP Version to 8.2 or 8.3 in GoDaddy cPanel
1. Open **cPanel → Select PHP Version** (or **MultiPHP Manager**).
2. Select **PHP 8.2** or **PHP 8.3** for `wellstaygetaway.com` (Laravel 12 requires PHP >= 8.2).
3. Ensure these extensions are enabled: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `intl`, `curl`, `zip`.

---

## Step 2: Create Your MySQL Database in GoDaddy cPanel
1. Open **cPanel → MySQL Databases** (or **MySQL Database Wizard**).
2. Create a database (e.g., `cpaneluser_wellstay`).
3. Create a MySQL user with a strong password.
4. Assign the user to the database with **ALL PRIVILEGES**.

---

## Step 3: Pull & Deploy via cPanel Git Version Control
1. Open **cPanel → Git Version Control**.
2. Click **Manage** on your `WellStayGetAway` repository:
   - Make sure the checked-out branch is **`data-cleanup`** (or `main` once merged).
   - Click **Pull or Deploy → Update from Remote**.
   - Click **Deploy HEAD Commit** (uses `.cpanel.yml` to copy the app and `.htaccess` into `public_html/` without overwriting your live `.env` or uploaded photos).
3. *(Note: If you cloned directly into `public_html` instead of a separate repo directory, simply clicking **Update from Remote** already places `.htaccess` and `backend/` into `public_html/`.)*

---

## Step 4: One-Time Backend Setup (cPanel Terminal / SSH)
Open **cPanel → Terminal** and run:

```bash
cd ~/public_html/backend

# 1. Install PHP dependencies (production only)
composer install --no-dev --optimize-autoloader

# 2. Create production .env file
cp .env.production.example .env
php artisan key:generate
```

Now open `public_html/backend/.env` in **cPanel File Manager → Edit** and fill in your MySQL values from Step 2:
```env
DB_DATABASE=your_cpanel_db_name
DB_USERNAME=your_cpanel_db_user
DB_PASSWORD="your_cpanel_db_password"
```

Then run migrations, seed your Admin account (`MaryAnnMendoza`), and optimize caches in **cPanel → Terminal**:

```bash
cd ~/public_html/backend
php artisan migrate --seed --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

*(Admin login: `https://wellstaygetaway.com/admin` — Username: `MaryAnnMendoza`, Password: `12345`.)*

---

## Step 5: Enable Automatic 15-Minute OTA Calendar Sync (Cron Job)
In **cPanel → Cron Jobs**, add a cron job running **Once Per Minute (`* * * * *`)**:

```bash
/usr/local/bin/php /home/YOUR_CPANEL_USER/public_html/backend/artisan schedule:run >> /dev/null 2>&1
```

This automatically pulls Airbnb, Agoda, Booking.com, Expedia, Trip.com, and Vrbo `.ics` feeds every 15 minutes and keeps your Master Calendar and Outbound `.ics` feeds in sync.

---

## Updating Frontend Changes in the Future
Whenever you edit files in `frontend/`, rebuild the hosted Vue bundle locally before pushing to GitHub:

```powershell
cd frontend
npm run build:hosted
```

Then commit and push — GoDaddy will serve the updated storefront immediately on your next **Update from Remote → Deploy HEAD Commit**.
