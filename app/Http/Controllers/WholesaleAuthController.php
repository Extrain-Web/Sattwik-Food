<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WholesaleRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** "Wholesale Customer Sign In" — only approved wholesalers get in here. */
class WholesaleAuthController extends Controller
{
    public function show(Request $request)
    {
        // ?redirect=/wholesale/products/… brings the customer back to that page (same-site paths only).
        $redirect = $request->query('redirect');
        if (is_string($redirect) && str_starts_with($redirect, '/') && ! str_starts_with($redirect, '//') && ! str_contains($redirect, '\\')) {
            session(['url.intended' => url($redirect)]);
        }

        $user = $request->user();
        if ($user && ($user->isWholesaler() || $user->isStaff())) {
            return redirect()->intended(route('wholesale'));
        }

        // A signed-in retail customer (only reachable if the route is not guest-only).
        return view('wholesale.login', ['signedInUser' => $user]);
    }

    public function login(Request $request)
    {
        // Text fields sent as arrays (name[]=…) count as empty, so the form can be shown again.
        $request->merge(array_map(fn ($v) => is_array($v) ? null : $v, $request->only(['email', 'password'])));
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Emails are matched case-insensitively. Older data may hold two accounts for one
        // mailbox (e.g. a retail one and a wholesale one): use the one the password opens.
        $user = User::whereRaw('lower(email) = ?', [$credentials['email']])
            ->orderByRaw("role = 'wholesaler' desc")
            ->get()
            ->first(fn (User $u) => Hash::check($credentials['password'], (string) $u->password));

        if (! $user) {
            // Only say "under review" when the password matches the application, so the form
            // doesn't reveal who has applied.
            $pending = WholesaleRequest::whereRaw('lower(email) = ?', [$credentials['email']])
                ->where('status', 'pending')
                ->latest()
                ->first();
            $pendingMatches = $pending && Hash::check($credentials['password'], (string) $pending->getRawOriginal('password'));

            return back()->withInput($request->only('email'))->withErrors([
                'email' => $pendingMatches
                    ? 'Your wholesale application is still under review. You can sign in once it is approved.'
                    : 'The email or password is incorrect.',
            ]);
        }

        if (! $user->isWholesaler() && ! $user->isStaff()) {
            if ($user->role === 'wholesaler_suspended') {
                $underReview = WholesaleRequest::where('user_id', $user->id)->where('status', 'pending')->exists();

                return back()->withInput($request->only('email'))->withErrors([
                    'email' => $underReview
                        ? 'Your wholesale application is under review again. You can sign in once it is approved.'
                        : 'Your wholesale access is paused. Please contact us, or apply again with this email and your current password.',
                ]);
            }

            return back()->withInput($request->only('email'))->withErrors([
                'email' => 'This account is not an approved wholesale account. Apply for wholesale access first.',
            ]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('wholesale'))->with('wholesale_notice', 'Welcome back, '.$user->name.'! Wholesale prices are now visible.');
    }
}
