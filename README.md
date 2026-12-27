# Property Management System (PMS)

A full-stack **Property Management System** built with a **Laravel 12 Admin Portal & REST API** (`backend/`) and a **Vue 3 + Vite Public Listings Frontend** (`frontend/`).

## Architecture

- **`backend/` (Laravel 12 + SQLite)**
  - **Admin Portal (`/admin`)**: Authenticated dashboard for property managers to manage listings (create, edit, publish/draft/rented/sold status, feature toggle, photo uploads & preset illustrations), review inquiries, and operate the **Multi-Channel Sync & Master Calendar** (`/admin/calendar`).
  - **Airbnb & Booking.com Two-Way Sync**:
    - **Inbound iCal Sync** (`php artisan pms:sync-calendars`, scheduled every 15 minutes + on-demand "Sync Now" buttons) parses RFC 5545 `.ics` feeds from Airbnb, Booking.com, and Vrbo, automatically blocking booked dates and releasing cancelled reservations.
    - **Outbound iCal Export** (`GET /ical/properties/{slug}/{token}.ics`) per property so Airbnb and Booking.com automatically block dates booked on any other platform or directly on this PMS.
    - **Real-Time OTA Webhooks** (`POST /api/webhooks/channels/{webhookToken}`) + built-in **Airbnb / Booking.com Booking Simulator** in the Admin Portal.
  - **Public REST API (`/api`)**:
    - `GET /api/stats` — Live marketplace summary counts
    - `GET /api/properties` — Paginated published listings with search, check-in/check-out availability filter, listing/property type, city, bedrooms, price range, featured filter, and sorting
    - `GET /api/properties/{slug}` — Single property detail + similar properties
    - `GET /api/properties/{slug}/availability` — Real-time blocked nights & connected channels
    - `POST /api/inquiries` — Submit viewing requests or instant direct bookings with overlap protection against Airbnb & Booking.com blocks
- **`frontend/` (Vue 3 + Vite + Vue Router)**
  - Public property marketplace where published listings appear automatically
  - Live hero search, check-in/check-out availability filtering, multi-filter toolbar, sorting, pagination
  - **Interactive Availability Calendar** on every listing page showing Airbnb, Booking.com, Direct, and Owner blocks in real time and preventing double bookings

## Getting Started

### 1. Run the Laravel Admin Portal & API (`backend/`)

```powershell
cd backend
php artisan migrate --seed
php artisan serve
```

- **Admin Portal**: http://127.0.0.1:8000/admin
- **REST API**: http://127.0.0.1:8000/api/properties
- **Admin Login**:
  - Username: `MaryAnnMendoza` (or `maryannmendoza@pms.local`)
  - Password: `12345`

### 2. Run the Vue.js Public Listings Frontend (`frontend/`)

In a second terminal:

```powershell
cd frontend
npm install
npm run dev
```

- **Public Listings Site**: http://localhost:5173

The Vite dev server automatically proxies `/api`, `/storage`, and `/images` requests to `http://127.0.0.1:8000`. You can also customize the backend URL by copying `frontend/.env.example` to `frontend/.env`.

## Verification

### Run Laravel Tests

```powershell
cd backend
php artisan test
```

### Build Vue.js Production Bundle

```powershell
cd frontend
npm run build
```
