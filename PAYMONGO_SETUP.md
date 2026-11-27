# PayMongo setup for JoePro

## 1. Create a test account

1. Open https://dashboard.paymongo.com/signup.
2. Verify the email address and finish the identity steps requested by PayMongo.
3. Test keys are available for development. Complete business verification before accepting real payments.

## 2. Copy the test secret key

1. Sign in to the PayMongo Dashboard.
2. Open **Settings → Product Settings → Developers**.
3. Copy the **Secret Test Key** beginning with `sk_test_`.
4. Do not use a public key (`pk_test_`) for this Laravel integration.
5. Never put a secret key in JavaScript, a screenshot, or Git.

Add the key to the local `.env` file:

```env
PAYMONGO_SECRET_KEY=sk_test_replace_this_with_your_key
PAYMONGO_CURRENCY=PHP
PAYMONGO_PAYMENT_METHODS=card,gcash,paymaya,grab_pay,qrph
```

Only list payment methods enabled for the PayMongo account. Then refresh Laravel configuration:

```powershell
php artisan config:clear
```

## 3. Make the webhook publicly reachable

PayMongo cannot send webhooks to a Laragon-only `localhost` address. During development, expose the site using an HTTPS tunnel. For production, use the deployed HTTPS domain.

The JoePro webhook address is:

```text
https://YOUR-PUBLIC-DOMAIN/webhooks/paymongo
```

The application already accepts POST requests at that URL, excludes it from CSRF validation, verifies PayMongo signatures, and handles `payment.paid` and `payment.failed`.

## 4. Register the webhook

1. In PayMongo, switch to **Test Mode**.
2. Open **Developer Tools → Webhooks**.
3. Choose **Add Endpoint** or **Create Webhook**.
4. Enter the public JoePro webhook URL.
5. Subscribe to `payment.paid` and `payment.failed`.
6. Save it and copy the webhook secret shown by PayMongo.

Add the secret to `.env`:

```env
PAYMONGO_WEBHOOK_SECRET=whsec_replace_this_with_your_webhook_secret
```

Run `php artisan config:clear` again.

## 5. Test the complete flow

1. Sign in as a tourist.
2. Create a booking and have the operator approve it.
3. Open the booking and select **Pay online with PayMongo**.
4. Complete a test payment on PayMongo's hosted checkout page.
5. Return to JoePro and confirm that the payment changes to **Paid** after the webhook arrives.
6. In PayMongo's Webhooks screen, inspect or resend an event if the status does not update.

## 6. Go live

1. Complete PayMongo identity and business verification.
2. Confirm that the required payment channels are active.
3. Deploy JoePro on a public HTTPS domain.
4. Create a separate webhook in **Live Mode** for the production URL.
5. Replace the test values on the production server with `sk_live_...` and the live webhook secret.
6. Keep `APP_DEBUG=false` in production and run `php artisan config:cache`.

Never copy live keys into this repository. If a secret is exposed, regenerate it immediately from PayMongo and update the server.
