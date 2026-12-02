<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

class DeliveryChargeController extends Controller
{
    private const KEYS = [
        'shipping_inside_label',
        'shipping_inside_fee',
        'shipping_outside_label',
        'shipping_outside_fee',
        'free_shipping_threshold',
        'same_day_enabled',
        'same_day_label',
        'same_day_fee',
        'same_day_note',
    ];

    public function edit()
    {
        $settings = SiteSetting::getAll();

        return view('admin.delivery.edit', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'shipping_inside_label' => ['nullable', 'string', 'max:60'],
            'shipping_inside_fee' => ['required', 'numeric', 'min:0'],
            'shipping_outside_label' => ['nullable', 'string', 'max:60'],
            'shipping_outside_fee' => ['required', 'numeric', 'min:0'],
            'free_shipping_threshold' => ['nullable', 'numeric', 'min:0'],
            'same_day_enabled' => ['nullable', 'boolean'],
            'same_day_label' => ['nullable', 'string', 'max:60'],
            'same_day_fee' => ['nullable', 'required_if:same_day_enabled,1', 'numeric', 'min:0'],
            'same_day_note' => ['nullable', 'string', 'max:120'],
        ], [
            'same_day_fee.required_if' => 'Set a charge for Same Day Delivery, or switch it off.',
        ]);
        $data['same_day_enabled'] = $request->boolean('same_day_enabled') ? '1' : '0';

        foreach (self::KEYS as $key) {
            SiteSetting::set($key, $data[$key] ?? null);
        }

        return redirect()->route('admin.delivery.edit')->with('status', 'Delivery charges updated.');
    }
}
