<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SocialLink;
use Illuminate\Http\Request;

class SocialLinkController extends Controller
{
    public function edit()
    {
        $links = SocialLink::all()->keyBy('platform');

        return view('admin.social-links.edit', compact('links'));
    }

    public function update(Request $request)
    {
        // "instagram.com/fayro" would become a link relative to this site, so add
        // https:// when no scheme was typed; anything but http(s) is rejected below.
        $links = $request->input('links', []);
        if (is_array($links)) {
            foreach ($links as $platform => $row) {
                $url = is_array($row) ? trim((string) ($row['url'] ?? '')) : '';
                if ($url !== '' && ! preg_match('#^[a-z][a-z0-9+.\-]*:#i', $url)) {
                    $links[$platform]['url'] = 'https://'.ltrim($url, '/');
                }
            }
            $request->merge(['links' => $links]);
        }

        $data = $request->validate([
            'links' => ['array'],
            'links.*.url' => ['nullable', 'string', 'max:255', 'url:http,https'],
            'links.*.is_active' => ['nullable', 'boolean'],
        ], [
            'links.*.url.url' => 'Each social link must be a full http:// or https:// web address.',
        ]);

        $sort = 0;

        foreach (array_keys(SocialLink::PLATFORMS) as $platform) {
            $row = $data['links'][$platform] ?? [];

            SocialLink::updateOrCreate(
                ['platform' => $platform],
                [
                    'url' => $row['url'] ?? null,
                    // Only really "on" when it is ticked AND has a URL to point at.
                    'is_active' => (bool) ($row['is_active'] ?? false) && filled($row['url'] ?? null),
                    'sort_order' => $sort++,
                ]
            );
        }

        return redirect()->route('admin.social-links.edit')->with('status', 'Social links updated successfully.');
    }
}
