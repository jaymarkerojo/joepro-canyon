# JoePro Canyoneering Adventures — Capstone 2 Defense Guide

## System purpose

JoePro is an exclusive booking platform for JoePro Canyoneering Adventures in Badian, Cebu. It is not a marketplace for unrelated tour providers. The application has two user roles:

- **Tourist** — browses packages, books schedules, pays, receives notifications, and reviews completed adventures.
- **JoePro operator** — manages JoePro packages and schedules, processes bookings, verifies manual payments, and views reports.

## Request flow

Every browser request follows the same Laravel flow:

1. A route in `routes/web.php` receives the URL.
2. Authentication checks whether the visitor is logged in.
3. A controller validates input and performs the action.
4. An Eloquent model reads or writes MySQL records.
5. A Blade view renders HTML styled with Tailwind CSS.

API requests use `routes/api.php` and return JSON instead of Blade HTML.

## Important code to explain

### Package images

`PackageController::storeImage()` stores uploads on Laravel's public disk. The database saves a path such as `storage/packages/photo.jpg`. The `public/storage` link makes that file accessible to the browser, and Blade displays it with `asset($package->image)`.

### Safe booking and capacity control

`BookingController::createBooking()` uses `DB::transaction()` and `lockForUpdate()`. The system locks the package schedule, checks the remaining slots, reserves the requested number, creates the booking, and sends an operator notification. If any step fails, Laravel rolls back all changes.

### Payments

`PayMongoService` creates a hosted PayMongo checkout session. The secret API key stays on the server. `PaymentController::webhook()` verifies PayMongo's signature before changing payment status. Manual bank transfers remain pending until the package operator verifies the submitted proof.

### Access control

Authenticated routes use Laravel's `auth` middleware. Controller methods call `requireRole()` for role checks and verify record ownership before updates. A tourist cannot manage an operator's package, and one operator cannot modify another operator's records.

### Validation

Laravel validates all submitted fields before database operations. Examples include supported image formats, maximum upload size, future booking dates, valid guest counts, email uniqueness, and allowed status values.

## Database relationships

- JoePro manages its Standard and Private packages.
- One package has many available schedules and bookings.
- One tourist has many bookings.
- One booking has payments and one review.
- Users receive many notifications.

Foreign keys protect these relationships, while model relationships make the code readable—for example, `$booking->package` and `$package->availability`.

## Useful defense demonstration

1. Log in as an operator and create a package with an image.
2. Add an available schedule.
3. Log in as a tourist and create a booking.
4. Show that available slots decrease.
5. Approve the booking as the operator.
6. Demonstrate PayMongo test checkout or manual payment verification.
7. Complete the adventure and submit a tourist review.
8. Show notifications and operator reports.

## Security points

- Passwords are hashed and never stored as plain text.
- Forms use CSRF protection.
- Input is validated server-side.
- Payment webhooks require a valid signature.
- Database transactions prevent partial bookings.
- Role and ownership checks prevent unauthorized changes.
- Production secrets belong in `.env`, never in source control.

## Verification commands

```powershell
php artisan test
npm run build
```

The first command verifies backend behavior. The second compiles the Tailwind CSS and JavaScript production assets.
