# DeskFlow — Co-Working & Meeting Space Booking Platform

![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![Filament](https://img.shields.io/badge/Filament-v5-FDAE4B?style=flat-square)
![Tests](https://img.shields.io/badge/Tests-Pest_PHP-10B981?style=flat-square)
![License](https://img.shields.io/badge/License-MIT-blue?style=flat-square)

**DeskFlow** is a full-stack room reservation and facility management platform built with **Laravel 13**, **Livewire**, and **Filament v5**. Engineered to mirror real-world production scheduling systems, it handles concurrent booking traffic safely using database-level pessimistic locking, interval overlap math, queued `.ics` calendar invites, and role-based facility administration.

> ![DeskFlow Preview](docs/screenshot-preview.png)
> *(Replace with a screenshot or GIF of your booking flow and Filament dashboard)*

---

## Live Demo & Credentials

* **Live Application:** `https://deskflow-demo.yourdomain.com`
* **One-Click Demo Access:** Click **"Login as Member"** or **"Login as Admin"** on the `/login` screen to explore immediately.
* **Manual Credentials:**
  * **Facility Admin:** `admin@deskflow.test` / `password`
  * **Standard Member:** `member@deskflow.test` / `password`

---

## Core Features

### Member Portal
* **Space Discovery & Filtering:** Browse active meeting rooms and workspaces filtered by guest capacity, availability date, and amenities (e.g., 4K Display, Whiteboard, Fiber Wi-Fi).
* **Real-Time Slot Picker:** Inspect open hourly time blocks dynamically calculated against space operating hours and existing reservations.
* **Instant Reservations & Calendar Sync:** Book spaces with unique reference codes (e.g., `DF-8X92K1`) and download RFC 5545 `.ics` calendar files for Google Calendar, Outlook, or Apple Calendar.
* **Self-Service Cancellations:** View upcoming and past bookings, with policy-enforced cancellations permitted up to 2 hours before the scheduled start time.

### Facility Admin Panel (Filament v5)
* **Space & Schedule Management:** Create and manage rooms, hourly rates, capacities, amenities, operating hours, and active/blackout status.
* **Reservation Oversight:** Search, filter, inspect, and override or cancel member bookings across all spaces.
* **Analytics Widgets:** Monitor 30-day revenue totals and weekly booking volume trends directly from the admin dashboard.

---

## Architecture & Engineering Highlights

DeskFlow goes beyond basic CRUD to demonstrate backend reliability and clean domain modeling:

* **Concurrency Control (`lockForUpdate`):** Prevents race-condition double-bookings under simultaneous requests. Inside an atomic `DB::transaction()`, `BookingService` acquires a pessimistic row lock on the parent `spaces` record before validating availability and inserting the reservation.
* **Interval Overlap Validation:** Uses strict boundary comparison (`starts_at < $requestedEnd` AND `ends_at > $requestedStart`) so back-to-back reservations (e.g., `10:00–11:00` and `11:00–12:00`) succeed while partial or full overlaps throw a domain `SlotUnavailableException`.
* **Integer-Based Currency Storage:** Stores all pricing (`hourly_rate_cents`, `total_amount_cents`) as unsigned integers to avoid floating-point rounding discrepancies.
* **Queued Notifications & Calendar Generation:** Dispatches confirmation emails with dynamically generated `.ics` attachments via background workers (`ShouldQueue`) to keep checkout responses fast.
* **Policy-Driven Authorization:** Enforces ownership, cancellation windows, and role boundaries (`UserRole` and `BookingStatus` backed PHP Enums) through `BookingPolicy` and Filament's `FilamentUser` contract.

---

## Tech Stack

| Layer | Technology | Purpose |
| :--- | :--- | :--- |
| **Backend Framework** | Laravel 13 (PHP 8.3+) | Routing, Eloquent ORM, Queues, Policies, Validation |
| **Frontend** | Blade + Livewire v4 + Tailwind CSS | Interactive slot selection and reactive space filtering |
| **Admin Panel** | Filament v5 | Resource CRUD, custom filters, and revenue/occupancy widgets |
| **Database** | MySQL 8.0+ / PostgreSQL | ACID transactions and row-level pessimistic locking |
| **Background Jobs** | Laravel Queue (Database / Redis) | Asynchronous confirmation emails and `.ics` attachments |
| **Testing** | Pest PHP | Feature and unit tests for overlap edge cases and policies |

---

## Database Schema Overview

* **`users`** — Accounts with enum-cast `role` (`member`, `admin`).
* **`spaces`** — Bookable rooms with `capacity`, `hourly_rate_cents`, `opens_at`, `closes_at`, and `is_active` flags.
* **`amenities` & `amenity_space`** — Many-to-many lookup and pivot tables for room equipment.
* **`bookings`** — Reservations linking `user_id` and `space_id` with composite-indexed `starts_at` / `ends_at` timestamps, `reference_code`, `total_amount_cents`, and `status` (`confirmed`, `cancelled`, `completed`).

---

## Local Setup

### Prerequisites
* PHP 8.3+ with `fileinfo`, `intl`, `mbstring`, `openssl`, `pdo_mysql` (or `pdo_pgsql`), and `zip` extensions enabled
* Composer & Node.js (v20+)
* MySQL 8.0+ or PostgreSQL 15+ *(recommended over SQLite to accurately exercise row-level locking)*

### Installation Steps

1. **Clone the repository and install dependencies**
   ```bash
   git clone [https://github.com/yourusername/deskflow.git](https://github.com/yourusername/deskflow.git)
   cd deskflow
   composer install
   npm install && npm run build
   ```

2. **Configure environment variables**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Update `DB_CONNECTION`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env` to match your local database.

3. **Run migrations and seed demo data**
   ```bash
   php artisan migrate --seed
   ```
   *Populates 6 co-working spaces, amenities, 15 sample users, and 40 historical/upcoming bookings.*

4. **Start the application and queue worker**
   ```bash
   php artisan serve
   php artisan queue:work
   ```
   Visit `http://127.0.0.1:8000` in your browser.

---

## Running Tests

DeskFlow includes a Pest PHP test suite covering double-booking prevention, back-to-back slot boundaries, cancellation deadlines, `.ics` downloads, and admin authorization:

```bash
php artisan test
```

---

## Future Roadmap

* **Stripe Checkout Integration:** Real payment capture and automated refunds via Laravel Cashier.
* **Recurring Reservations:** Weekly/monthly booking series with conflict pre-checks.
* **Blackout Dates & Holidays:** Space-specific holiday schedules and maintenance windows.
* **Automated Reminders:** Scheduled Artisan command sending email/SMS reminders 24 hours prior to check-in.

---

## License

This project is open-sourced under the [MIT License](LICENSE).
