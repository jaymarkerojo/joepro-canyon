<?php

namespace App\Http\Controllers;

use App\Models\RegistrationVerification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password_hash)) {
            return back()
                ->withErrors(['email' => 'Invalid email or password.'])
                ->withInput();
        }

        if ($user->status !== 'active') {
            return back()
                ->withErrors(['email' => 'Your account is currently suspended.'])
                ->withInput();
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:75'],
            'last_name' => ['required', 'string', 'max:75'],
            'email' => ['required', 'email:rfc,dns', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $code = (string) random_int(100000, 999999);
        RegistrationVerification::updateOrCreate(['email' => strtolower($data['email'])], [
            'code_hash' => Hash::make($code),
            'registration_data' => [
                'first_name' => $data['first_name'], 'last_name' => $data['last_name'],
                'full_name' => trim($data['first_name'].' '.$data['last_name']), 'phone' => $data['phone'] ?? null,
                'password_hash' => Hash::make($data['password']),
            ],
            'attempts' => 0, 'expires_at' => now()->addMinutes(10),
        ]);

        Mail::raw("Your JoePro registration code is: {$code}\n\nThis code expires in 10 minutes.", fn ($message) => $message->to($data['email'])->subject('Confirm your JoePro email'));

        $redirect = redirect()->route('register.verify', ['email' => $data['email']])
            ->with('success', 'We sent a six-digit confirmation code to your email.');

        // Laragon's default log mailer does not deliver email. Show the code only
        // in local development so the complete verification flow remains testable.
        if (app()->isLocal() && config('mail.default') === 'log') {
            $redirect->with('local_registration_code', $code);
        }

        return $redirect;
    }

    public function showRegistrationVerification(Request $request)
    {
        return view('auth.verify-registration', ['email' => $request->query('email')]);
    }

    public function verifyRegistration(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email'], 'code' => ['required', 'digits:6']]);
        $verification = RegistrationVerification::where('email', strtolower($data['email']))->first();

        abort_unless($verification && $verification->expires_at->isFuture(), 422, 'The confirmation code is invalid or expired.');
        abort_if($verification->attempts >= 5, 429, 'Too many incorrect attempts. Please register again.');
        $verification->increment('attempts');
        abort_unless(Hash::check($data['code'], $verification->code_hash), 422, 'The confirmation code is invalid or expired.');

        $registration = $verification->registration_data;
        $user = User::create([
            'role' => 'tourist', 'first_name' => $registration['first_name'], 'last_name' => $registration['last_name'],
            'full_name' => $registration['full_name'],
            'email' => $verification->email, 'phone' => $registration['phone'],
            'password_hash' => $registration['password_hash'], 'status' => 'active',
        ]);
        $verification->delete();
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Email confirmed. Welcome to JoePro!');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function showForgot()
    {
        return view('auth.forgot');
    }

    public function forgot(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', $data['email'])->first();

        $localResetUrl = null;

        if ($user) {
            $token = Str::random(64);

            $user->update([
                'reset_token' => hash('sha256', $token),
                'reset_token_expiry' => now()->addHour(),
            ]);

            $url = route('password.reset', $token)
                .'?email='.urlencode($user->email);

            Mail::raw(
                "Reset your JoePro password:\n\n{$url}\n\nThis link expires in 1 hour.",
                function ($message) use ($user) {
                    $message->to($user->email)
                        ->subject('JoePro Password Reset');
                }
            );

            if (app()->isLocal() && config('mail.default') === 'log') {
                $localResetUrl = $url;
            }
        }

        return back()
            ->with('success', 'If the email exists, a password reset link has been sent.')
            ->with('local_reset_url', $localResetUrl);
    }

    public function showReset(string $token, Request $request)
    {
        return view('auth.reset', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $user = User::where('email', $data['email'])
            ->where('reset_token', hash('sha256', $data['token']))
            ->where('reset_token_expiry', '>', now())
            ->first();

        if (! $user) {
            return back()->withErrors([
                'email' => 'This reset link is invalid or expired.',
            ]);
        }

        $user->update([
            'password_hash' => Hash::make($data['password']),
            'reset_token' => null,
            'reset_token_expiry' => null,
        ]);

        return redirect()
            ->route('login')
            ->with('success', 'Password updated. You may now log in.');
    }

    public function account()
    {
        return view('account.edit', [
            'user' => Auth::user(),
        ]);
    }

    public function updateAccount(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:75'],
            'last_name' => ['required', 'string', 'max:75'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => [
                'required',
                'email',
                'max:150',
                'unique:users,email,'.$user->id,
            ],
            'password' => ['nullable', 'confirmed', 'min:8'],
            'current_password' => ['exclude_without:password', 'required', 'current_password'],
        ]);

        $user->first_name = $data['first_name'];
        $user->last_name = $data['last_name'];
        $user->full_name = trim($data['first_name'].' '.$data['last_name']);
        $user->phone = $data['phone'] ?? null;
        $user->email = $data['email'];

        if (! empty($data['password'])) {
            $user->password_hash = Hash::make($data['password']);
        }

        $user->save();

        return back()->with('success', 'Account information updated.');
    }
}
