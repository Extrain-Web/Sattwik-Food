<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AboutPageController extends Controller
{
    /** Plain text/HTML settings this screen owns. */
    private const KEYS = [
        'about_hero_title',
        'about_hero_subtitle',
        'about_title',
        'about_content',
        'about_mission_title',
        'about_mission_content',
        'about_vision_title',
        'about_vision_content',
        'about_counters_title',
        'about_why_choose_us_title',
    ];

    /** Image settings this screen owns (uploads and "Remove image" boxes). */
    private const IMAGE_KEYS = [
        'about_image',
        'about_mission_image',
        'about_vision_image',
    ];

    public function edit()
    {
        $settings = SiteSetting::getAll();
        $counters = json_decode($settings['about_counters'] ?? '[]', true) ?: [];
        $whyChooseUs = json_decode($settings['about_why_choose_us'] ?? '[]', true) ?: [];

        return view('admin.about.edit', compact('settings', 'counters', 'whyChooseUs'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'about_hero_title' => ['nullable', 'string', 'max:255'],
            'about_hero_subtitle' => ['nullable', 'string', 'max:500'],
            'about_title' => ['nullable', 'string', 'max:255'],
            'about_content' => ['nullable', 'string'],
            'about_mission_title' => ['nullable', 'string', 'max:255'],
            'about_mission_content' => ['nullable', 'string'],
            'about_vision_title' => ['nullable', 'string', 'max:255'],
            'about_vision_content' => ['nullable', 'string'],
            'about_counters_title' => ['nullable', 'string', 'max:255'],
            'about_why_choose_us_title' => ['nullable', 'string', 'max:255'],
            'about_image' => ['nullable', 'image', 'max:4096'],
            'about_mission_image' => ['nullable', 'image', 'max:4096'],
            'about_vision_image' => ['nullable', 'image', 'max:4096'],
            'remove_about_image' => ['nullable', 'boolean'],
            'remove_about_mission_image' => ['nullable', 'boolean'],
            'remove_about_vision_image' => ['nullable', 'boolean'],
            'counters' => ['array'],
            'counters.*.label' => ['nullable', 'required_with:counters.*.value', 'string', 'max:100'],
            'counters.*.value' => ['nullable', 'required_with:counters.*.label', 'string', 'max:20'],
            'counters.*.suffix' => ['nullable', 'string', 'max:10'],
            'why_choose_us' => ['array'],
            'why_choose_us.*.icon' => ['nullable', 'string', 'max:100'],
            'why_choose_us.*.title' => ['nullable', 'string', 'max:255'],
            'why_choose_us.*.description' => ['nullable', 'string', 'max:500'],
        ], [], [
            'counters.*.label' => 'counter label',
            'counters.*.value' => 'counter value',
        ]);

        foreach (self::KEYS as $key) {
            SiteSetting::set($key, $data[$key] ?? null);
        }

        // Images: a new upload replaces the old file; "Remove image" clears the
        // setting and deletes the file so the storefront falls back to its default.
        foreach (self::IMAGE_KEYS as $key) {
            if ($request->hasFile($key)) {
                $this->deleteImage(SiteSetting::get($key));
                SiteSetting::set($key, app(\App\Services\ImageOptimizer::class)->store($request->file($key), 'about'));
            } elseif ($request->boolean('remove_'.$key)) {
                $this->deleteImage(SiteSetting::get($key));
                SiteSetting::set($key, null);
            }
        }

        // Keep only rows that actually have a label and a value.
        $counters = collect($data['counters'] ?? [])
            ->filter(fn ($c) => filled($c['label'] ?? null) && filled($c['value'] ?? null))
            ->map(fn ($c) => [
                'label' => $c['label'],
                'value' => $c['value'],
                'suffix' => $c['suffix'] ?? null,
            ])
            ->values();

        SiteSetting::set('about_counters', $counters->toJson());

        $whyChooseUs = collect($data['why_choose_us'] ?? [])
            ->filter(fn ($w) => filled($w['title'] ?? null))
            ->map(fn ($w) => [
                'icon' => $w['icon'] ?? null,
                'title' => $w['title'],
                'description' => $w['description'] ?? null,
            ])
            ->values();
        SiteSetting::set('about_why_choose_us', $whyChooseUs->toJson());

        return redirect()->route('admin.about.edit')->with('status', 'About page updated successfully.');
    }

    /** Deletes an uploaded about image (never remote URLs, bundled public/images or shared demo files). */
    private function deleteImage(?string $path): void
    {
        if (blank($path) || str_starts_with($path, 'http') || str_starts_with($path, 'images/') || str_starts_with($path, 'demo/')) {
            return;
        }

        Storage::disk('public')->delete($path);
    }
}
