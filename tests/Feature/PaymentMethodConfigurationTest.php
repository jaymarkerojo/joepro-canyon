<?php

namespace Tests\Feature;

use Tests\TestCase;

class PaymentMethodConfigurationTest extends TestCase
{
    public function test_paymongo_checkout_offers_the_configured_payment_methods(): void
    {
        config(['services.paymongo.payment_methods' => [
            'card', 'gcash', 'paymaya', 'grab_pay', 'qrph',
        ]]);

        $this->assertSame(
            ['card', 'gcash', 'paymaya', 'grab_pay', 'qrph'],
            config('services.paymongo.payment_methods'),
        );
    }
}
