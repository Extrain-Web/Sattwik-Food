<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

class SiteSettingController extends Controller
{
    private const KEYS = [
        'site_description',
        'facebook_url',
        'instagram_url',
        'twitter_url',
        'app_store_url',
        'google_play_url',
        'contact_address',
        'contact_phone',
        'contact_email',
        'flash_sale_ends_at', // read by HomeController for the flash-sale countdown
    ];

    public function index()
    {
        return view('admin.settings.index');
    }

    public function edit()
    {
        $settings = SiteSetting::getAll();

        return view('admin.settings.edit', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'site_description' => ['nullable', 'string'],
            'facebook_url' => ['nullable', 'string', 'max:255'],
            'instagram_url' => ['nullable', 'string', 'max:255'],
            'twitter_url' => ['nullable', 'string', 'max:255'],
            'app_store_url' => ['nullable', 'url:http,https', 'max:255'],
            'google_play_url' => ['nullable', 'url:http,https', 'max:255'],
            'contact_address' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'flash_sale_ends_at' => ['nullable', 'date'],
        ]);

        // Stored as "Y-m-d H:i:s" (app timezone), the format the countdown parses.
        if (filled($data['flash_sale_ends_at'] ?? null)) {
            $data['flash_sale_ends_at'] = \Carbon\Carbon::parse($data['flash_sale_ends_at'])->format('Y-m-d H:i:s');
        }

        foreach (self::KEYS as $key) {
            SiteSetting::set($key, $data[$key] ?? null);
        }

        return redirect()->route('admin.settings.general')->with('status', 'Settings updated successfully.');
    }
}
