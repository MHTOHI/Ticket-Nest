# TicketNest – Event Management & Ticketing Platform

A full-stack, production-grade event ticketing platform rebuilt with **Modern PHP 8+**, **Tailwind CSS**, **Vanilla JavaScript**, and **MySQL / SQLite**.

Admins and event creators publish events with multi-tier ticket pricing and high-resolution cover artwork, while attendees discover experiences, hold seats in real-time, apply promotional coupons, simulate secure card checkouts, and generate **scannable cryptographic QR e-tickets and PDF passes**.

---

## 🚀 Live Local Development Server

The application is currently running live at:
**[http://localhost:8000](http://localhost:8000)**

### Quick Command (if restarting):
```powershell
php -c php.ini -S localhost:8000
```
*(Zero setup needed: automatically uses SQLite database in `data/ticketnest.sqlite` with seed events and users, or connects to your MySQL/MariaDB server if running!)*

---

## 🎨 Design & Frontend Re-creation Highlights

1. **Brand & Identity (`assets/images/`)**:
   - Custom SVG Logo: Dynamic ticket notch monogram with gradient glow, cyan accents, and modern typography (`assets/images/logo.svg`).
   - Standalone icon mark for mobile and favicon (`assets/images/logo-icon.svg`, `assets/images/favicon.svg`).

2. **Tailwind CSS & Visual Design**:
   - Modern indigo/violet gradient primary aesthetic, slate neutrals, and emerald/amber/rose status indicators.
   - Glassmorphism sticky headers, backdrop blur overlays, and responsive mobile drawer navigation.
   - Perforated ticket stub designs with real-time capacity meters and live countdown timers.

3. **High-Resolution Event Photography**:
   - Integrated curated Unsplash photography across concerts, tech conferences, coding workshops, marathons, and food festivals.
   - Category-specific automatic fallback banners whenever an event is created without a custom cover image.

4. **Vanilla JavaScript Enhancements (`assets/js/app.js`)**:
   - **Ticket Stepper & Dynamic Attendee Generator**: Clicking `+` / `-` dynamically calculates subtotals in real-time and adds/removes individual attendee name inputs on the fly.
   - **Payment Card Formatter**: Auto-formats credit card numbers with spaces (`#### #### #### ####`), auto-formats expiry dates (`MM/YY`), and auto-detects card brands (Visa, Mastercard, Amex).
   - **1-Click Test Card Autofill**: Instant test buttons for Visa, Mastercard, and edge-case declines.
   - **1-Click Demo Login**: Fast login buttons for Admin, Scanner, and Attendee accounts.
   - **Mobile Camera Gate Scanner**: Hardware `BarcodeDetector` support with live video feed.

---

## 💳 Payment Window & Refund Policy

**30-minute payment window**
- Booking a paid ticket creates a `pending_payment` booking that holds the seats for **30 minutes** (`HOLD_MINUTES` in `.env`).
- The user pays on `user/checkout.php` (simulated card gateway, live countdown). A successful payment confirms the booking and activates the tickets.
- If the booking is not paid within 30 minutes it becomes `expired`, its tickets are voided and the seats are open for anyone to book again (checked on every page load, plus `bin/expire_holds.php` for cron).
- Free tickets skip payment and are confirmed immediately.

**Cancellation refund policy (customer cancels a paid booking)**

| When the customer cancels | Refund |
|---|---|
| 36 hours or more before the event starts | 100% (full refund) |
| Between 36 and 24 hours before the start | 50% (half refund) |
| Less than 24 hours before the start | 0% (no refund) |

- If the organiser cancels the booking or the whole event, the customer always gets 100% back.
- Every refund is recorded on the payment transaction (`payments.refund_percent`, `payments.refund_amount`, `refund_ref`, status `refunded` / `partially_refunded`) and shown on the booking page under **Payment & Refund Transactions**, in the cancellation email and on the PDF ticket.
- Rules live in `includes/booking.php` (`release_expired_holds()`, `pay_registration()`, `refund_policy()`, `refund_payment()`); limits in `config/config.php`.

**Test cards:** `4242 4242 4242 4242` (approved), `5555 5555 5555 4444` (approved), `4000 0000 0000 0002` (declined), `4000 0000 0000 9995` (insufficient funds). Any future expiry, any CVV.

---

## 🔐 Access & Accounts

For security and privacy, no account credentials or passwords are published in this repository.

- **Attendees:** Create an account directly on the registration page (`register.php`).
- **Admin & Gate Scanner:** Seeded locally for development only—manage roles and credentials in your local database (`admin/users.php`) and change default passwords before any deployment.

---

## 🧪 Automated Test Suite

Run the automated test suite anytime:
```powershell
php -c php.ini tests/run_tests.php
```
All 47 tests pass (CSV formula sanitization, Bcrypt length boundary, Luhn payment card validation, pricing math, XSS output escaping, the 30-minute payment hold and the 36h / 24h refund policy).

---

## 📦 Project Structure

```
event ticketin 2/
├── admin/                  # Admin dashboard, event forms, bookings, scanner, coupons
├── assets/
│   ├── css/style.css       # Tailwind complements, badges, spinners, print media
│   ├── js/app.js           # Vanilla JS interactive components
│   └── images/             # SVG Logos, brand marks, and favicon
├── config/config.php       # App settings, currency, seat hold duration
├── data/ticketnest.sqlite  # Zero-config SQLite database
├── database.sql            # MySQL schema & demo dataset
├── includes/               # Shared backend logic, auth, booking, PDF generator
├── tests/run_tests.php     # Automated test suite
├── user/                   # User dashboard, checkout, bookings, PDF download
├── event.php               # Event details & interactive ticket booking
├── index.php               # 7-section discovery landing page
├── login.php               # Split-screen sign-in with 1-click demo login
├── register.php            # Attendee registration
├── book.php                # Booking concurrency & seat hold validation
└── php.ini                 # PHP configuration with SQLite & MySQL extensions
```
