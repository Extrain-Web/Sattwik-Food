<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Support\PaymentMethods;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Admin → Settings → Payment Methods: which ways to pay the checkout offers. */
class PaymentMethodController extends Controller
{
    public function edit()
    {
        $methods = collect(PaymentMethods::ALL)->mapWithKeys(fn ($m) => [$m => PaymentMethods::config($m)])->all();

        return view('admin.payment-methods.edit', [
            'methods' => $methods,
            'amountMode' => PaymentMethods::amountMode(),
            'piprapayKeySaved' => filled(SiteSetting::get('piprapay_api_key')),
            'piprapayEnvKey' => filled(config('services.piprapay.api_key')),
            'piprapayBaseUrl' => SiteSetting::get('piprapay_base_url') ?: '',
            'piprapayEnvUrl' => (string) config('services.piprapay.base_url'),
        ]);
    }

    public function update(Request $request)
    {
        $rules = [
            'cod_enabled' => ['nullable', 'boolean'],
            'cod_note' => ['nullable', 'string', 'max:300'],
            'manual_amount' => ['required', Rule::in(array_keys(PaymentMethods::AMOUNT_MODES))],
            'piprapay_enabled' => ['nullable', 'boolean'],
            'piprapay_api_key' => ['nullable', 'string', 'max:255'],
            'clear_piprapay_api_key' => ['nullable', 'boolean'],
            'piprapay_base_url' => ['nullable', 'url:http,https', 'max:255'],
        ];
        $labels = [];

        foreach (PaymentMethods::MANUAL as $m) {
            $name = PaymentMethods::wallet($m)['label'];
            // Rocket account numbers are the 11-digit mobile number plus one check digit.
            $pattern = $m === 'rocket' ? '/^01[3-9]\d{8}\d?$/' : '/^01[3-9]\d{8}$/';

            $rules["{$m}_enabled"] = ['nullable', 'boolean'];
            $rules["{$m}_number"] = ['nullable', "required_if:{$m}_enabled,1", 'regex:'.$pattern];
            $rules["{$m}_type"] = ['required', Rule::in(array_keys(PaymentMethods::ACCOUNT_TYPES))];
            $rules["{$m}_instructions"] = ['nullable', 'string', 'max:2000'];

            $labels["{$m}_number"] = "{$name} account number";
            $labels["{$m}_type"] = "{$name} account type";
            $labels["{$m}_instructions"] = "{$name} instructions";
        }

        $data = $request->validate($rules, [
            'required_if' => 'Enter the :attribute to switch it on.',
            'regex' => 'The :attribute must be a valid Bangladeshi mobile number (e.g. 01712345678).',
        ], $labels + [
            'cod_note' => 'Cash on Delivery note',
            'piprapay_base_url' => 'PipraPay base URL',
            'piprapay_api_key' => 'PipraPay API key',
        ]);

        $on = fn (string $key) => $request->boolean($key);

        // PipraPay can only be switched on with a key and a base URL (saved here or in .env).
        $newKey = trim((string) ($data['piprapay_api_key'] ?? ''));
        $clearKey = $request->boolean('clear_piprapay_api_key') && $newKey === '';
        $keyAfter = $newKey !== '' ? $newKey : ($clearKey ? '' : (string) SiteSetting::get('piprapay_api_key'));
        $urlAfter = trim((string) ($data['piprapay_base_url'] ?? ''));

        if ($on('piprapay_enabled') && ! filled($keyAfter ?: config('services.piprapay.api_key'))) {
            throw ValidationException::withMessages(['piprapay_api_key' => 'Enter the PipraPay API key to switch online payment on.']);
        }
        if ($on('piprapay_enabled') && ! filled($urlAfter ?: config('services.piprapay.base_url'))) {
            throw ValidationException::withMessages(['piprapay_base_url' => 'Enter the PipraPay base URL to switch online payment on.']);
        }

        $anyOn = $on('cod_enabled') || $on('piprapay_enabled')
            || collect(PaymentMethods::MANUAL)->contains(fn ($m) => $on("{$m}_enabled"));
        if (! $anyOn) {
            throw ValidationException::withMessages(['cod_enabled' => 'Keep at least one payment method switched on, otherwise customers cannot place orders.']);
        }

        SiteSetting::set('payment_cod_enabled', $on('cod_enabled') ? '1' : '0');
        SiteSetting::set('payment_cod_note', trim((string) ($data['cod_note'] ?? '')));
        SiteSetting::set('payment_manual_amount', $data['manual_amount']);

        foreach (PaymentMethods::MANUAL as $m) {
            SiteSetting::set("payment_{$m}_enabled", $on("{$m}_enabled") ? '1' : '0');
            SiteSetting::set("payment_{$m}_number", preg_replace('/\D+/', '', (string) ($data["{$m}_number"] ?? '')) ?: null);
            SiteSetting::set("payment_{$m}_type", $data["{$m}_type"]);
            $instructions = trim(str_replace("\r\n", "\n", (string) ($data["{$m}_instructions"] ?? '')));
            // Untouched default text is not saved, so later wording fixes still reach it.
            SiteSetting::set("payment_{$m}_instructions", $instructions === PaymentMethods::defaultInstructions($m) ? null : ($instructions ?: null));
        }

        SiteSetting::set('payment_piprapay_enabled', $on('piprapay_enabled') ? '1' : '0');
        SiteSetting::set('piprapay_base_url', $urlAfter ?: null);
        if ($newKey !== '') {
            SiteSetting::set('piprapay_api_key', $newKey);
        } elseif ($clearKey) {
            SiteSetting::set('piprapay_api_key', null);
        }

        return redirect()->route('admin.payment-methods.edit')->with('status', 'Payment methods saved.');
    }
}
