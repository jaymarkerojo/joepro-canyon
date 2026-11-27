<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\PaymentSetting;
use App\Services\PayMongoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PaymentController extends Controller
{
    public function settings()
    {
        $this->requireRole('operator');

        return view('operator.payments.settings', [
            'settings' => auth()->user()->paymentSetting,
        ]);
    }

    public function updateSettings(Request $request)
    {
        $this->requireRole('operator');

        $data = $request->validate([
            'bank_name' => ['nullable', 'string', 'max:100'],
            'account_name' => ['nullable', 'string', 'max:150'],
            'account_number' => ['nullable', 'string', 'max:80'],
            'qr_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $settings = PaymentSetting::firstOrNew(['operator_id' => auth()->id()]);
        $settings->fill(collect($data)->except('qr_image')->all());

        if ($request->hasFile('qr_image')) {
            if ($settings->qr_image) {
                Storage::disk('public')->delete($settings->qr_image);
            }

            $settings->qr_image = $request->file('qr_image')->store('payment-qr', 'public');
        }

        $settings->save();

        return back()->with('success', 'Payment QR and bank details updated.');
    }

    public function index()
    {
        $payments = Payment::whereHas('booking', fn ($q) => $q->where('tourist_id', auth()->id()))
            ->with('booking.package')->latest()->paginate(15);

        return view('payments.index', compact('payments'));
    }

    public function checkout(Booking $booking, PayMongoService $payMongo)
    {
        abort_unless($booking->tourist_id === auth()->id(), 403);
        abort_unless(in_array($booking->status, ['pending', 'approved'], true), 422);
        abort_if($booking->payments()->where('status', 'paid')->exists(), 422, 'This booking is already paid.');

        $payment = Payment::firstOrCreate(
            ['booking_id' => $booking->id],
            [
                'amount' => $booking->total_amount,
                'method' => 'gcash',
                'provider' => 'paymongo',
                'status' => 'pending',
            ]
        );

        try {
            $checkout = $payMongo->createCheckout($booking);
            $payment->update([
                'checkout_session_id' => $checkout['id'],
                'method' => 'paymongo',
                'provider' => 'paymongo',
                'status' => 'pending',
            ]);
        } catch (Throwable $e) {
            Log::warning('PayMongo checkout could not be created.', [
                'booking_id' => $booking->id,
                'message' => $e->getMessage(),
            ]);

            return back()->withErrors(['payment' => 'PayMongo could not be reached. Check the internet connection and try again.']);
        }

        return redirect()->away($checkout['url']);
    }

    public function status(Booking $booking)
    {
        abort_unless($booking->tourist_id === auth()->id(), 403);

        $payment = $booking->payments()->latest()->first();

        return response()->json([
            'status' => $payment?->status ?? 'not_started',
            'method' => $payment?->method,
            'paid_at' => $payment?->paid_at?->toIso8601String(),
        ]);
    }

    public function return(Booking $booking)
    {
        abort_unless($booking->tourist_id === auth()->id(), 403);

        return redirect()->route('bookings.show', $booking)
            ->with('success', 'Payment page completed. Your payment status will be confirmed by PayMongo webhook.');
    }

    public function cancel(Booking $booking)
    {
        abort_unless($booking->tourist_id === auth()->id(), 403);

        return redirect()->route('bookings.show', $booking)
            ->with('success', 'Payment was cancelled. You can try again.');
    }

    public function submitBankTransfer(Request $request, Booking $booking)
    {
        abort_unless($booking->tourist_id === auth()->id(), 403);
        abort_unless(in_array($booking->status, ['pending', 'approved'], true), 422);
        $directPayment = $booking->operator->paymentSetting;
        abort_unless(
            $directPayment && ($directPayment->qr_image || $directPayment->account_number),
            422,
            'Direct QR or bank transfer is not configured. Please use PayMongo QR Ph.'
        );

        $data = $request->validate([
            'reference' => ['required', 'string', 'max:150'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $payment = Payment::updateOrCreate(
            ['booking_id' => $booking->id],
            [
                'amount' => $booking->total_amount,
                'method' => 'bank_transfer',
                'provider' => 'manual',
                'provider_reference' => $data['reference'],
                // Payment proofs are private financial documents. They are served
                // only through the authorized proof() action below.
                'proof_path' => $request->file('proof')->store('payment-proofs'),
                'verification_notes' => null,
                'submitted_at' => now(),
                'verified_by' => null,
                'status' => 'pending',
                'paid_at' => null,
            ]
        );

        Notification::create([
            'user_id' => $booking->operator_id,
            'title' => 'Payment proof submitted',
            'message' => 'Bank-transfer proof for '.$booking->booking_ref.' is ready for verification.',
            'type' => 'payment',
            'link' => route('operator.bookings.show', $booking),
        ]);

        return back()->with('success', 'Payment proof submitted. The operator will verify it shortly.');
    }

    public function verify(Request $request, Payment $payment)
    {
        $this->authorizeOperatorPayment($payment);
        abort_unless($payment->status === 'pending', 422);

        $data = $request->validate(['notes' => ['nullable', 'string', 'max:1000']]);
        $payment->update([
            'status' => 'paid',
            'paid_at' => now(),
            'verified_by' => auth()->id(),
            'verification_notes' => $data['notes'] ?? null,
        ]);
        $payment->booking()->update(['status' => 'approved']);

        Notification::create([
            'user_id' => $payment->booking->tourist_id,
            'title' => 'Payment verified',
            'message' => 'Your payment for '.$payment->booking->booking_ref.' was verified.',
            'type' => 'payment',
            'link' => route('bookings.show', $payment->booking),
        ]);

        return back()->with('success', 'Payment verified.');
    }

    public function reject(Request $request, Payment $payment)
    {
        $this->authorizeOperatorPayment($payment);
        abort_unless($payment->status === 'pending', 422);

        $data = $request->validate(['notes' => ['required', 'string', 'max:1000']]);
        $payment->update([
            'status' => 'failed',
            'verified_by' => auth()->id(),
            'verification_notes' => $data['notes'],
            'paid_at' => null,
        ]);

        Notification::create([
            'user_id' => $payment->booking->tourist_id,
            'title' => 'Payment needs attention',
            'message' => 'Payment for '.$payment->booking->booking_ref.' was not verified: '.$data['notes'],
            'type' => 'payment',
            'link' => route('bookings.show', $payment->booking),
        ]);

        return back()->with('success', 'Payment proof rejected and the tourist was notified.');
    }

    public function proof(Payment $payment): StreamedResponse
    {
        $this->authorizeOperatorPayment($payment);
        abort_unless($payment->proof_path && Storage::exists($payment->proof_path), 404);

        return Storage::download($payment->proof_path);
    }

    public function webhook(Request $request)
    {
        $raw = $request->getContent();
        $header = $request->header('Paymongo-Signature') ?: $request->header('X-Paymongo-Signature');
        $secret = config('services.paymongo.webhook_secret');

        if (! $header || ! $secret) {
            return response()->json(['message' => 'Webhook not configured.'], 401);
        }

        $parts = [];
        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', $part, 2), 2, null);
            $parts[$key] = $value;
        }

        $timestamp = $parts['t'] ?? null;
        $testSignature = $parts['te'] ?? null;
        $liveSignature = $parts['li'] ?? null;
        $signature = $liveSignature ?: $testSignature;

        $tolerance = max(300, (int) config('services.paymongo.webhook_tolerance', 300));

        if (! ctype_digit((string) $timestamp) || abs(now()->timestamp - (int) $timestamp) > $tolerance) {
            return response()->json(['message' => 'Expired webhook signature.'], 401);
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$raw, $secret);

        if (! $signature || ! hash_equals($expected, $signature)) {
            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $payload = json_decode($raw, true);
        $type = data_get($payload, 'data.attributes.type');

        if (in_array($type, ['payment.paid', 'payment.failed'], true)) {
            $resource = data_get($payload, 'data.attributes.data', []);
            $providerReference = data_get($resource, 'id');

            $payment = Payment::where('provider_reference', $providerReference)->first();

            if (! $payment) {
                $bookingReference = data_get($resource, 'attributes.external_reference_number')
                    ?: data_get($resource, 'attributes.description');
                if ($bookingReference && preg_match('/CA-[A-Z0-9]+/', $bookingReference, $matches)) {
                    $booking = Booking::where('booking_ref', $matches[0])->first();
                    if ($booking) {
                        $payment = Payment::firstOrCreate(
                            ['booking_id' => $booking->id],
                            [
                                'amount' => $booking->total_amount,
                                'method' => 'gcash',
                                'provider' => 'paymongo',
                            ]
                        );
                    }
                }
            }

            if ($payment) {
                DB::transaction(function () use ($payment, $type, $providerReference, $resource) {
                    $payment = Payment::lockForUpdate()->findOrFail($payment->id);
                    $wasAlreadyPaid = $payment->status === 'paid';

                    // Webhook delivery order is not guaranteed. Never allow a late
                    // failure event to reverse an already verified payment.
                    if ($type === 'payment.failed' && $wasAlreadyPaid) {
                        return;
                    }

                    if ($type === 'payment.paid' && ! $this->paymentDetailsMatch($payment, $resource)) {
                        Log::warning('Ignored PayMongo payment with mismatched amount or currency.', [
                            'payment_id' => $payment->id,
                            'provider_reference' => $providerReference,
                        ]);

                        return;
                    }

                    $payment->update([
                        'provider_reference' => $providerReference,
                        'method' => data_get($resource, 'attributes.source.type', $payment->method),
                        'status' => $type === 'payment.paid' ? 'paid' : 'failed',
                        'paid_at' => $type === 'payment.paid' ? now() : null,
                    ]);

                    // PayMongo is the source of truth for online payments. Once it
                    // confirms payment, the corresponding reservation is approved.
                    if ($type === 'payment.paid') {
                        $payment->booking()->update(['status' => 'approved']);
                    }

                    if ($type === 'payment.paid' && ! $wasAlreadyPaid) {
                        Notification::create([
                            'user_id' => $payment->booking->tourist_id,
                            'title' => 'Payment verified',
                            'message' => 'Payment for booking '.$payment->booking->booking_ref.' has been verified.',
                            'type' => 'payment',
                            'link' => route('bookings.show', $payment->booking),
                        ]);
                    }
                });
            }
        }

        return response()->json(['received' => true]);
    }

    private function paymentDetailsMatch(Payment $payment, array $resource): bool
    {
        $amountInCentavos = data_get($resource, 'attributes.amount');
        $currency = strtoupper((string) data_get($resource, 'attributes.currency'));
        $expectedAmount = (int) round(((float) $payment->amount) * 100);
        $expectedCurrency = strtoupper((string) config('services.paymongo.currency', 'PHP'));

        return is_numeric($amountInCentavos)
            && (int) $amountInCentavos === $expectedAmount
            && $currency === $expectedCurrency;
    }

    private function authorizeOperatorPayment(Payment $payment): void
    {
        $this->requireRole('operator');
        $payment->loadMissing('booking');
        abort_unless($payment->booking->operator_id === auth()->id(), 403);
    }
}
