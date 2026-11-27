<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Models\Package;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $featuredPackages = Package::query()
        ->where('is_available', true)
        ->withAvg('reviews', 'rating')
        ->withCount('reviews')
        ->latest()
        ->limit(3)
        ->get();

    return view('home', compact('featuredPackages'));
})->name('home');

Route::get('/packages', [PackageController::class, 'index'])->name('packages.index');
Route::get('/packages/{package}', [PackageController::class, 'show'])->name('packages.show');
Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    // Allow enough attempts for classroom testing while still limiting abuse.
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');
    Route::get('/register/verify', [AuthController::class, 'showRegistrationVerification'])->name('register.verify');
    Route::post('/register/verify', [AuthController::class, 'verifyRegistration'])->middleware('throttle:10,1')->name('register.verify.store');
    Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    // Password reset emails are still rate-limited, but 10 requests per minute prevents
    // accidental double-clicks during classroom testing from blocking a real user.
    Route::post('/forgot-password', [AuthController::class, 'forgot'])->middleware('throttle:10,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/account', [AuthController::class, 'account'])->name('account.edit');
    Route::put('/account', [AuthController::class, 'updateAccount'])->name('account.update');

    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/create/{package}', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::get('/bookings/{booking}/edit', [BookingController::class, 'edit'])->name('bookings.edit');
    Route::put('/bookings/{booking}', [BookingController::class, 'update'])->name('bookings.update');
    Route::put('/bookings/{booking}/reschedule', [BookingController::class, 'touristReschedule'])->name('bookings.reschedule');

    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/{booking}/status', [PaymentController::class, 'status'])->name('payments.status');
    Route::post('/payments/{booking}/checkout', [PaymentController::class, 'checkout'])->name('payments.checkout');
    Route::get('/payments/{booking}/return', [PaymentController::class, 'return'])->name('payments.return');
    Route::get('/payments/{booking}/cancel', [PaymentController::class, 'cancel'])->name('payments.cancel');

    Route::post('/reviews', [ReviewController::class, 'store'])->name('reviews.store');
    Route::put('/reviews/{review}', [ReviewController::class, 'update'])->name('reviews.update');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');
    Route::post('/reviews/{review}/reply', [ReviewController::class, 'reply'])->name('reviews.reply');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/live/updates', [NotificationController::class, 'live'])->name('live.updates');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

    Route::prefix('operator')->name('operator.')->group(function () {
        Route::get('/packages', [PackageController::class, 'operatorIndex'])->name('packages.index');
        Route::get('/packages/create', [PackageController::class, 'create'])->name('packages.create');
        Route::post('/packages', [PackageController::class, 'store'])->name('packages.store');
        Route::get('/packages/{package}/edit', [PackageController::class, 'edit'])->name('packages.edit');
        Route::put('/packages/{package}', [PackageController::class, 'update'])->name('packages.update');
        Route::get('/packages/{package}/availability', [PackageController::class, 'availability'])->name('packages.availability');
        Route::post('/packages/{package}/availability', [PackageController::class, 'storeAvailability'])->name('packages.availability.store');
        Route::delete('/packages/{package}/availability/{availability}', [PackageController::class, 'destroyAvailability'])->name('packages.availability.destroy');

        Route::get('/bookings', [BookingController::class, 'operatorIndex'])->name('bookings.index');
        Route::get('/bookings/{booking}', [BookingController::class, 'operatorShow'])->name('bookings.show');
        Route::put('/bookings/{booking}/reschedule', [BookingController::class, 'reschedule'])->name('bookings.reschedule');
        Route::post('/bookings/{booking}/complete', [BookingController::class, 'complete'])->name('bookings.complete');
        Route::post('/bookings/{booking}/notify', [NotificationController::class, 'sendBookingUpdate'])->name('bookings.notify');
        Route::post('/payments/{payment}/verify', [PaymentController::class, 'verify'])->name('payments.verify');
        Route::post('/payments/{payment}/reject', [PaymentController::class, 'reject'])->name('payments.reject');
        Route::get('/payments/{payment}/proof', [PaymentController::class, 'proof'])->name('payments.proof');

        Route::get('/reports', [ReportController::class, 'operator'])->name('reports');
    });

});

Route::post('/webhooks/paymongo', [PaymentController::class, 'webhook'])->name('webhooks.paymongo');
