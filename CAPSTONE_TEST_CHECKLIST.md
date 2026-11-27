# JoePro Capstone 2 Testing Checklist

Use test accounts and PayMongo **test mode** only. Never use live keys or real customer payment details during the defense.

## Start the application

Open Laragon and start MySQL, then run these commands in the project folder:

```powershell
php artisan migrate
php artisan db:seed
npm run build
php artisan serve
```

Open `http://127.0.0.1:8000`.

For PayMongo webhooks, keep the Laravel server running and open a second terminal:

```powershell
ngrok http 8000
```

Update `APP_URL` with the current HTTPS ngrok URL, clear configuration, and register this webhook URL in PayMongo:

```text
https://YOUR-NGROK-DOMAIN/webhooks/paymongo
```

```powershell
php artisan optimize:clear
```

## 1. Authentication and account management

- Register with a valid email and confirm that a six-digit code is received.
- Try an invalid email, duplicate email, short password, and mismatched password confirmation.
- Try a wrong confirmation code five times and confirm that further attempts are blocked.
- Log in using correct and incorrect passwords.
- Confirm that a suspended account cannot log in.
- Request a password reset and use the received link once.
- Update name and phone number.
- Confirm that the verified email cannot be changed from the profile.
- Confirm that changing the password requires the current password.
- Confirm that Logout appears in the profile dropdown and ends the session.

## 2. Package management

- As operator, create both Standard and Private packages with images.
- Edit the title, price, inclusions, image, maximum guests, and availability status.
- Add, update, and remove available tour dates.
- Confirm that a schedule with booked guests cannot be deleted.
- Hide a package and confirm tourists cannot open it directly or through the API.
- Delete an unused package and confirm the custom confirmation popup appears.
- Confirm packages containing bookings cannot be deleted.

## 3. Booking module

- As tourist, book Standard and Private packages.
- For Private, test every vehicle and roundtrip/drop-off option.
- Confirm the displayed total matches the stored booking total.
- Try a past date, nonexistent date, zero guests, too many guests, and a sold-out date.
- Create two bookings for the last available space and confirm only one succeeds.
- As operator, approve and reject pending bookings.
- Confirm rejecting or cancelling returns the reserved slots.
- Confirm a paid booking cannot be cancelled directly.
- Confirm an unpaid booking cannot be marked completed.

## 4. Payment module

- Use PayMongo test keys and PayMongo test payment details only.
- Start checkout and confirm it redirects to PayMongo.
- Complete a successful test payment and confirm the webhook changes the status to Paid.
- Cancel or fail a test payment and confirm the booking remains payable.
- Refresh the return page and confirm duplicate payment rows are not created.
- Submit a bank-transfer proof as tourist.
- Confirm another tourist cannot view that proof.
- Confirm only the assigned operator can download, approve, or reject it.
- Confirm an operator rejection displays its notes to the tourist.
- Confirm delayed failed webhooks cannot change a paid payment back to Failed.

## 5. Reviews and notifications

- Confirm guests can read reviews but cannot submit one.
- Confirm tourists cannot review pending, approved, rejected, or future bookings.
- Complete a paid past booking and submit one review.
- Try to submit a second review for the same booking.
- Edit and delete the review and check the confirmation popup.
- As operator, reply to a review belonging to the operator's package.
- Confirm booking, payment, and review notifications reach only the correct account.
- Test Mark as Read and Mark All as Read.

## 6. Reports, permissions, and presentation checks

- Compare dashboard and report totals with the actual booking and payment records.
- Try opening another tourist's booking URL and another operator's package URL; expect 403.
- Open protected URLs while logged out; expect a login redirect or API 401.
- Test at desktop width and a 390-pixel phone width.
- Test Chrome/Edge responsive mode with Slow 3G and confirm repeated clicks do not duplicate submissions.
- Check every navigation link, empty state, validation message, and 404 page.
- Run `php artisan test` before the defense. Every test must pass.

## Required environment settings

For local demonstrations, configure a real SMTP test inbox and PayMongo test credentials in `.env`. Before public deployment use `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, secure session cookies, a permanent domain, production mail, database backups, and queue workers.
