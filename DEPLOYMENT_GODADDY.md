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

## Step 4: Browser Setup Installer (No Terminal / SSH Required!)

Since GoDaddy shared hosting plans often do not include cPanel Terminal, use the built-in browser installer at **`https://wellstaygetaway.com/setup.php`**:

1. **Upload `vendor.zip` (one-time):**
   - Upload `vendor.zip` (generated locally in `c:\App\PMS\vendor.zip`) into `public_html/backend/` via **cPanel → File Manager → Upload**.
2. **Create your private unlock token:**
   - Inside **cPanel → File Manager → `public_html/backend/`**, click **+ File**, name it `.setup-token`, edit it, type any secret passcode (6+ characters), and Save.
3. **Open `https://wellstaygetaway.com/setup.php` in your browser:**
   - Enter the passcode you saved in `.setup-token`.
   - **Step 1:** Click **Extract `backend/vendor.zip` Now** (or extract it in cPanel File Manager).
   - **Step 2:** Enter your GoDaddy MySQL Database Name, Username, and Password (`localhost`), then click **Test MySQL & Save `.env`** (automatically generates `APP_KEY`).
   - **Step 3:** Click **Run Migrations, Seed Admin & Cache**.
   - **Step 4:** Verify `https://wellstaygetaway.com/` and `https://wellstaygetaway.com/admin` (`MaryAnnMendoza` / `12345`), then click **Delete `setup.php` & `.setup-token` Now** to lock down the site.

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
