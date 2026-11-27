<?php

return [
    'paymongo' => [
        'secret_key' => env('PAYMONGO_SECRET_KEY'),
        'webhook_secret' => env('PAYMONGO_WEBHOOK_SECRET'),
        // The HMAC signature remains mandatory. This tolerance can be widened
        // for local demonstrations when Windows has the wrong time zone.
        'webhook_tolerance' => (int) env('PAYMONGO_WEBHOOK_TOLERANCE', 300),
        'currency' => env('PAYMONGO_CURRENCY', 'PHP'),
        'payment_methods' => array_values(array_filter(array_map(
            'trim',
            explode(',', env('PAYMONGO_PAYMENT_METHODS', 'card,gcash,paymaya,grab_pay,qrph'))
        ))),
        'base_url' => 'https://api.paymongo.com',
    ],
];
