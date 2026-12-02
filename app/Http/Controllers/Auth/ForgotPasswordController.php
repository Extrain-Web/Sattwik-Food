<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\ResetPasswordOtpMail;
use App\Models\User;
use App\Support\MailConfig;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules\Password;

class ForgotPasswordController extends Controller
{
    /** Step 1: Show Forgot Password Email Form */
    public function showForgotForm()
    {
        return view('auth.forgot-password');
    }

    /** Step 1 Action: Generate OTP and send email */
    public function sendOtp(Request $request)
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $email = strtolower(trim($request->email));
        $emailKey = md5($email);
        $lockoutKey = 'otp_lockout_' . $emailKey;

        // Check 30-minute lockout
        if ($lockout = cache()->get($lockoutKey)) {
            $diffSeconds = Carbon::now()->diffInSeconds($lockout, false);
            if ($diffSeconds > 0) {
                $minutes = (int) ceil($diffSeconds / 60);
                return back()->withErrors([
                    'email' => "Too many attempts. Please wait {$minutes} minute(s) before requesting an OTP code again.",
                ])->withInput();
            }
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            return back()->withErrors([
                'email' => 'We could not find an account with that email address.',
            ])->withInput();
        }

        // Same cooldown and 5-send limit as "Resend", so re-submitting this form can't spam codes.
        if (cache()->has('otp_resend_cooldown_' . $emailKey)) {
            return back()->withErrors([
                'email' => 'A code was just sent to this email. Please wait a little before requesting another one.',
            ])->withInput();
        }
        $sends = (int) cache()->get('otp_resend_count_' . $emailKey, 0) + 1;
        if ($sends > 5) {
            cache()->put($lockoutKey, Carbon::now()->addMinutes(30), Carbon::now()->addMinutes(30));
            cache()->forget('otp_resend_count_' . $emailKey);

            return back()->withErrors([
                'email' => 'Too many attempts. Please wait 30 minute(s) before requesting an OTP code again.',
            ])->withInput();
        }

        $otp = (string) random_int(100000, 999999);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => Hash::make($otp),
                'created_at' => now(),
            ]
        );

        // Apply dynamic SMTP settings from Admin if configured
        MailConfig::apply();

        try {
            Mail::to($user->email)->send(new ResetPasswordOtpMail($otp, $user->name));
        } catch (\Throwable $e) {
            Log::error('Password reset email failed: ' . $e->getMessage());

            return back()->withErrors([
                'email' => 'We could not send the verification email right now. Please try again in a few minutes.',
            ])->withInput();
        }

        // Save email in session & clear previous verification
        session([
            'password_reset_email' => $user->email,
        ]);
        session()->forget('password_reset_verified');

        // Count this send towards the resend limit (re-submitting the form must not reset it),
        // and start a fresh wrong-code counter for the new code.
        cache()->put('otp_resend_count_' . $emailKey, $sends, now()->addMinutes(35));
        cache()->put('otp_resend_cooldown_' . $emailKey, true, now()->addSeconds(40));
        cache()->forget('otp_verify_attempts_' . $emailKey);

        return redirect()->route('password.verify.show');
    }

    /** Step 2: Show Dedicated OTP Verification Form */
    public function showVerifyOtpForm(Request $request)
    {
        $email = session('password_reset_email');

        if (! $email) {
            return redirect()->route('password.request')->withErrors([
                'email' => 'Please enter your email address first.',
            ]);
        }

        $emailKey = md5(strtolower(trim($email)));
        $lockoutKey = 'otp_lockout_' . $emailKey;
        $counterKey = 'otp_resend_count_' . $emailKey;

        $isLocked = false;
        $lockoutMinutes = 0;
        if ($lockout = cache()->get($lockoutKey)) {
            $diffSeconds = Carbon::now()->diffInSeconds($lockout, false);
            if ($diffSeconds > 0) {
                $isLocked = true;
                $lockoutMinutes = (int) ceil($diffSeconds / 60);
            }
        }

        $attempts = (int) cache()->get($counterKey, 0);
        $resendsLeft = max(0, 5 - $attempts);

        return view('auth.verify-otp', compact('email', 'isLocked', 'lockoutMinutes', 'resendsLeft'));
    }

    /** Step 2 Action: Verify 6-digit OTP */
    public function verifyOtp(Request $request)
    {
        // The email comes from the session set in step 1 — never from the form,
        // so a visitor cannot verify a code for somebody else's account.
        $email = session('password_reset_email');
        if (! $email) {
            return redirect()->route('password.request')->withErrors([
                'email' => 'Please enter your email address first.',
            ]);
        }

        $request->validate([
            'otp' => ['required', 'string', 'size:6'],
        ]);

        $attemptsKey = 'otp_verify_attempts_' . md5(strtolower(trim($email)));

        $record = DB::table('password_reset_tokens')
            ->where('email', $email)
            ->first();

        if (! $record) {
            return back()->withErrors([
                'otp' => 'No OTP request found for this email. Please request a new code.',
            ]);
        }

        // Check if OTP is expired (15 minutes limit)
        if (Carbon::parse($record->created_at)->addMinutes(15)->isPast()) {
            return back()->withErrors([
                'otp' => 'This OTP code has expired. Please request a new code.',
            ]);
        }

        // Verify OTP match — 5 wrong codes and the code is thrown away.
        if (! Hash::check($request->otp, $record->token)) {
            $attempts = (int) cache()->get($attemptsKey, 0) + 1;

            if ($attempts >= 5) {
                DB::table('password_reset_tokens')->where('email', $email)->delete();
                cache()->forget($attemptsKey);

                return back()->withErrors([
                    'otp' => 'Too many wrong codes. This code is no longer valid — please request a new one.',
                ]);
            }

            cache()->put($attemptsKey, $attempts, now()->addMinutes(15));

            return back()->withErrors([
                'otp' => 'The verification code you entered is incorrect. ' . (5 - $attempts) . ' attempt(s) remaining.',
            ]);
        }

        cache()->forget($attemptsKey);

        // Mark as verified in session
        session([
            'password_reset_verified' => true,
            'password_reset_email' => $email,
        ]);

        return redirect()->route('password.reset');
    }

    /** Step 3: Show Dedicated New Password Form */
    public function showResetForm(Request $request)
    {
        $email = session('password_reset_email');
        $verified = session('password_reset_verified');

        if (! $email || ! $verified) {
            return redirect()->route('password.request')->withErrors([
                'email' => 'Please verify your OTP code first.',
            ]);
        }

        return view('auth.reset-password', compact('email'));
    }

    /** Step 3 Action: Set New Password */
    public function resetPassword(Request $request)
    {
        $email = session('password_reset_email');
        $verified = session('password_reset_verified');

        if (! $email || ! $verified) {
            return redirect()->route('password.request')->withErrors([
                'email' => 'Session expired. Please request a new OTP.',
            ]);
        }

        $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = User::where('email', $email)->first();

        if (! $user) {
            return redirect()->route('password.request')->withErrors([
                'email' => 'User not found.',
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($request->password),
            // Sign out "remember me" logins on other devices.
            'remember_token' => \Illuminate\Support\Str::random(60),
        ])->save();

        // Clean up reset token, session, and resend limits
        DB::table('password_reset_tokens')->where('email', $email)->delete();
        session()->forget(['password_reset_email', 'password_reset_verified']);

        $emailKey = md5(strtolower(trim($email)));
        cache()->forget('otp_resend_count_' . $emailKey);
        cache()->forget('otp_lockout_' . $emailKey);

        return redirect()->route('login')
            ->with('status', 'Password reset successfully!')
            ->with('success', 'Password reset successfully!');
    }

    /** Resend OTP with strict 5-attempt limit & 30-minute lockout */
    public function resendOtp(Request $request)
    {
        $email = session('password_reset_email');

        if (! $email) {
            return redirect()->route('password.request')->withErrors([
                'email' => 'Please enter your email address first.',
            ]);
        }

        $emailKey = md5(strtolower(trim($email)));
        $lockoutKey = 'otp_lockout_' . $emailKey;
        $counterKey = 'otp_resend_count_' . $emailKey;

        // Check if 30-minute lockout is active
        if ($lockout = cache()->get($lockoutKey)) {
            $diffSeconds = Carbon::now()->diffInSeconds($lockout, false);
            if ($diffSeconds > 0) {
                $minutes = (int) ceil($diffSeconds / 60);
                return back()->withErrors([
                    'otp' => "You have reached the maximum of 5 resend attempts. Please wait {$minutes} minute(s) before trying again.",
                ]);
            }
        }

        // Server-side cooldown between sends (the on-page timer alone can be bypassed).
        $cooldownKey = 'otp_resend_cooldown_' . $emailKey;
        if (cache()->has($cooldownKey)) {
            return back()->withErrors([
                'otp' => 'Please wait a little before requesting another code.',
            ]);
        }

        // Check attempts: 5 resends allowed, the 6th locks for 30 minutes.
        $attempts = (int) cache()->get($counterKey, 0) + 1;

        if ($attempts > 5) {
            // Lock out for 30 minutes
            cache()->put($lockoutKey, Carbon::now()->addMinutes(30), Carbon::now()->addMinutes(30));
            cache()->forget($counterKey);

            return back()->withErrors([
                'otp' => 'You have reached the maximum limit of 5 resends. Please wait 30 minutes before trying again.',
            ]);
        }

        cache()->put($counterKey, $attempts, Carbon::now()->addMinutes(35));

        $user = User::where('email', $email)->first();

        if (! $user) {
            return back()->withErrors([
                'email' => 'We could not find an account with that email address.',
            ]);
        }

        $otp = (string) random_int(100000, 999999);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => Hash::make($otp),
                'created_at' => now(),
            ]
        );

        MailConfig::apply();

        try {
            Mail::to($user->email)->send(new ResetPasswordOtpMail($otp, $user->name));
        } catch (\Throwable $e) {
            Log::error('Password reset email resend failed: ' . $e->getMessage());

            return back()->withErrors([
                'otp' => 'We could not send the verification email right now. Please try again in a few minutes.',
            ]);
        }

        cache()->put($cooldownKey, true, now()->addSeconds(40));
        cache()->forget('otp_verify_attempts_' . $emailKey);

        return redirect()->route('password.verify.show');
    }
}
