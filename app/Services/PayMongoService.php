<?php

namespace App\Services;

use App\Models\Booking;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PayMongoService
{
    /** @return array{id: string, url: string} */
    public function createCheckout(Booking $booking): array
    {
        $secret = config('services.paymongo.secret_key');

        if (! $secret) {
            throw new RuntimeException('PAYMONGO_SECRET_KEY is not configured.');
        }

        $booking->load('package', 'tourist');

        $payload = [
            'data' => [
                'attributes' => [
                    'line_items' => [[
                        'currency' => config('services.paymongo.currency', 'PHP'),
                        'amount' => (int) round($booking->total_amount * 100),
                        'name' => $booking->package->title,
                        'quantity' => 1,
                    ]],
                    'payment_method_types' => config('services.paymongo.payment_methods'),
                    'success_url' => route('payments.return', $booking),
                    'cancel_url' => route('payments.cancel', $booking),
                    'description' => 'JoePro booking '.$booking->booking_ref,
                    'reference_number' => $booking->booking_ref,
                    'billing' => array_filter([
                        'name' => $booking->tourist->full_name,
                        'email' => $booking->tourist->email,
                        'phone' => $booking->tourist->phone,
                    ]),
                    'send_email_receipt' => false,
                    'show_description' => true,
                    'show_line_items' => true,
                ],
            ],
        ];

        $response = Http::withBasicAuth($secret, '')
            ->acceptJson()
            ->asJson()
            ->withHeaders([
                'Idempotency-Key' => 'booking-'.$booking->id,
            ])
            ->post(config('services.paymongo.base_url').'/v2/checkout_sessions', $payload);

        if ($response->failed()) {
            $detail = data_get($response->json(), 'errors.0.detail', 'Unable to create PayMongo checkout session.');
            throw new RuntimeException($detail);
        }

        $id = data_get($response->json(), 'data.id');
        $url = data_get($response->json(), 'data.attributes.checkout_url');

        if (! $id || ! $url) {
            throw new RuntimeException('PayMongo did not return a complete checkout session.');
        }

        return ['id' => $id, 'url' => $url];
    }
}
