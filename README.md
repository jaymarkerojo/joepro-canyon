# JoePro — Adventure Booking Platform

A full-stack Laravel + MySQL + Blade + Tailwind + Vite booking system for JoePro.

## Included modules

- Authentication & Account Management
  - Tourist/operator registration
  - Login/logout
  - Password reset by email
  - Update account information
- Package Module
  - Tourist/operator package listing
  - Package details
  - Operator add/update/delete package
  - Operator manages per-date availability
- Booking Module
  - Tourist creates booking
  - Tourist views history/details
  - Tourist cancels pending/approved booking
  - Operator approves/rejects booking
  - Capacity is checked and reserved transactionally
- Payment Module
  - PayMongo Hosted Checkout
  - GCash, cards, Maya/PayMaya, GrabPay/QRPH as available in the PayMongo account
  - Server-side webhook verification
  - Payment history/details
- Review Module
  - Tourist submits/edits/deletes reviews
  - Tourist/operator views reviews
  - Operator replies to reviews
- Notification Module
  - Receive/view/mark-read
  - Server-side notifications for bookings/payments/reviews
- Dashboard & Reports
  - Role-specific dashboard
  - Operator booking and transaction reports

## Recommended stack

- Laravel 13
- PHP 8.3+
- MySQL/MariaDB
- Blade
- Tailwind CSS 4
- Vite
- Vanilla JavaScript
- PayMongo Hosted Checkout
- Laragon on Windows

Laravel's current 13.x docs use Vite for asset bundling and provide official starter kits, but this starter intentionally keeps the UI in Blade so your capstone is easy to understand and defend. 

## 1. Create the Laravel project in Laragon

If you already have `canyon-adventures`, back it up first.

```powershell
cd C:\laragon\www
composer create-project laravel/laravel:^13.0 canyon-adventures
cd canyon-adventures
```

If your existing project is already Laravel 12, you can copy the application files from this package and keep Laravel 12.

## 2. Copy this package into the Laravel project

Copy the folders/files from this archive into the root of your Laravel project, replacing matching application files when prompted.

Do NOT overwrite your `.env` unless you intentionally want to.

## 3. Configure MySQL

Create a database in HeidiSQL/phpMyAdmin:

```sql
CREATE DATABASE canyon_adventures
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

Then update `.env`:

```env
APP_NAME="JoePro"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://canyon-adventures.test

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=canyon_adventures
DB_USERNAME=root
DB_PASSWORD=

MAIL_MAILER=log
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS="noreply@canyonadventures.test"
MAIL_FROM_NAME="${APP_NAME}"

PAYMONGO_SECRET_KEY=
PAYMONGO_WEBHOOK_SECRET=
PAYMONGO_CURRENCY=PHP
```

For real password-reset emails, replace the `MAIL_*` values with your SMTP provider.

## 4. Install frontend dependencies

```powershell
npm install
npm run build
```

For active development:

```powershell
npm run dev
```

In another terminal:

```powershell
php artisan serve
```

Or use Laragon's Apache/Nginx virtual host and open:

`http://canyon-adventures.test`

## 5. Run migrations and seed demo data

```powershell
php artisan migrate:fresh --seed
php artisan storage:link
php artisan optimize:clear
```

Demo accounts:

- Operator: `operator@canyonadventures.ph`
- Tourist: `tourist@canyonadventures.ph`

Password for all demo accounts:

`Password123!`

The seeder generates the password hash with Laravel's `Hash` facade; do not use the placeholder hashes from the original SQL document.

## 6. PayMongo test mode

Create a PayMongo account and use a TEST secret key during development.

Add:

```env
PAYMONGO_SECRET_KEY=sk_test_xxxxxxxxx
PAYMONGO_WEBHOOK_SECRET=whsk_xxxxxxxxx
```

The application creates a PayMongo v2 Hosted Checkout Session from the backend and redirects the tourist to the PayMongo-hosted payment page.

Register:

```text
POST https://YOUR-DOMAIN/webhooks/paymongo
```

Subscribe to at least:

```text
payment.paid
payment.failed
```

For local testing, PayMongo requires a publicly accessible HTTPS webhook endpoint; localhost cannot receive live webhook deliveries. Use a tunnel such as ngrok for testing.

## 7. Production checklist

Before publishing:

1. Set `APP_ENV=production`
2. Set `APP_DEBUG=false`
3. Set a real `APP_KEY`
4. Use a production MySQL database
5. Use HTTPS
6. Use PayMongo LIVE keys only in production
7. Register a separate production PayMongo webhook
8. Keep secret keys out of Git
9. Run:
   ```powershell
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   npm run build
   ```
10. Configure the web server document root to Laravel's `public` directory.
11. Configure backups for MySQL.
12. Test login, booking, capacity, payment, webhook, cancellation, review and role restrictions before defense.

## Important

This is a capstone-ready application foundation, not a claim that a real payment account, domain, SMTP service, production server, or SSL certificate has been provisioned for you. Payment goes live only after you supply your PayMongo credentials and register the production webhook.

## Main routes

Public:
- `/`
- `/packages`
- `/packages/{package}`

Authentication:
- `/register`
- `/login`
- `/forgot-password`
- `/reset-password/{token}`
- `/logout`

Authenticated:
- `/dashboard`
- `/account`
- `/bookings`
- `/payments`
- `/reviews`
- `/notifications`

Operator:
- `/operator/packages`
- `/operator/packages/create`
- `/operator/bookings`
- `/operator/reports`

Payment webhook:
- `/webhooks/paymongo`

API:
- `GET /api/packages`
- `GET /api/packages/{package}`
- `GET /api/packages/{package}/availability`
- `POST /api/bookings`
- `GET /api/bookings/{booking}`
