<?php

namespace App\Http\Controllers;

use App\Mail\WholesaleStatusMail;
use App\Models\User;
use App\Models\WholesaleRequest;
use App\Services\TelegramNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class WholesaleController extends Controller
{
    public function index()
    {
        return view('wholesale.apply');
    }

    public function store(Request $request, TelegramNotifier $telegram)
    {
        // Simple spam trap: real visitors never fill the hidden field.
        if (filled($request->input('hp_contact'))) {
            return redirect()->route('wholesale.apply')->with('wholesale_sent', true);
        }

        // Text fields sent as arrays (name[]=…) count as empty, so the form can be shown again.
        $request->merge(array_map(fn ($v) => is_array($v) ? null : $v, $request->only(['name', 'email', 'password', 'password_confirmation', 'phone', 'whatsapp', 'company_name', 'website', 'city', 'message'])));

        // Validate a normalised copy, so the form comes back with what the visitor typed.
        $input = $request->all();

        // Accept "mysite.com" as well as "https://mysite.com".
        $website = is_string($input['website'] ?? null) ? trim($input['website']) : '';
        if ($website !== '' && ! preg_match('#^https?://#i', $website)) {
            $input['website'] = 'https://'.$website;
        }

        // Emails are stored lower-case and compared case-insensitively.
        if (is_string($input['email'] ?? null)) {
            $input['email'] = Str::lower(trim($input['email']));
        }

        $phoneRule = ['regex:/^(?:\+?88)?01[3-9]\d{8}$|^\+?\d{8,15}$/'];

        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
            'phone' => ['required', 'string', 'max:20', ...$phoneRule],
            'whatsapp' => ['nullable', 'string', 'max:20', ...$phoneRule],
            'company_name' => ['required', 'string', 'max:150'],
            'website' => ['nullable', 'url', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'trade_license' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'message' => ['nullable', 'string', 'max:2000'],
        ], [
            'phone.regex' => 'Please enter a valid phone number (e.g. 01700000000).',
            'whatsapp.regex' => 'Please enter a valid WhatsApp number (e.g. 01700000000).',
            'password.confirmed' => 'The two passwords do not match.',
            'website.url' => 'Please enter a valid website address (e.g. www.yourshop.com).',
            'trade_license.mimes' => 'Trade licence must be a PNG, JPG/JPEG or PDF file.',
            'trade_license.max' => 'Trade licence file must be 5 MB or smaller.',
        ])->validate();

        $back = fn (string $message) => back()->withInput($request->except('password', 'password_confirmation', 'trade_license'))
            ->withErrors(['email' => $message]);

        // One open application per email.
        if (WholesaleRequest::whereRaw('lower(email) = ?', [$data['email']])->where('status', 'pending')->exists()) {
            return $back('An application with this email is already waiting for review.');
        }

        // One account per mailbox. A paused wholesaler may re-apply with their current password;
        // approval then re-activates that same account.
        $existing = User::whereRaw('lower(email) = ?', [$data['email']])->orderByRaw("role = 'wholesaler_suspended' desc")->first();
        if ($existing) {
            if ($existing->isWholesaler()) {
                return $back('This email already has an approved wholesale account. Please sign in with it instead.');
            }
            if ($existing->role !== 'wholesaler_suspended') {
                return $back($request->user()?->id === $existing->id
                    ? 'You are signed in with this email as a retail customer. Please use a different email for your wholesale account.'
                    : 'This email already has a Sattwik Foods account. Please use a different email for your wholesale account.');
            }
            if (! Hash::check($data['password'], (string) $existing->password)) {
                return $back('This email already has a wholesale login that is paused. Enter that account\'s current password to re-apply, or contact us.');
            }
            $data['user_id'] = $existing->id;
        }

        unset($data['trade_license']);
        if ($file = $request->file('trade_license')) {
            $data['trade_license_path'] = $file->store('wholesale-licenses', WholesaleRequest::LICENSE_DISK);
            $data['trade_license_name'] = mb_substr($file->getClientOriginalName(), 0, 200);
        }
        $data['status'] = 'pending';
        $data['ip'] = $request->ip();

        $wholesale = WholesaleRequest::create($data);

        rescue(fn () => $telegram->wholesaleRequest($wholesale), report: false);
        WholesaleStatusMail::notify($wholesale, 'received');

        return redirect()->route('wholesale.apply')->with('wholesale_sent', true);
    }
}
