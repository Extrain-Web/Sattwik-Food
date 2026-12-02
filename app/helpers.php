<?php

if (! function_exists('image_url')) {
    function image_url(?string $path, string $placeholderText = 'No+Image'): string
    {
        if (! $path) {
            return "https://placehold.co/400x400/F5F2F2/083369?text={$placeholderText}";
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return asset('storage/'.$path);
    }
}

if (! function_exists('is_video')) {
    /**
     * Whether a stored media path points at a video file.
     */
    function is_video(?string $path): bool
    {
        if (! $path) {
            return false;
        }

        $extension = strtolower(pathinfo(parse_url($path, PHP_URL_PATH) ?? $path, PATHINFO_EXTENSION));

        return in_array($extension, ['mp4', 'mov', 'webm', 'ogv', 'ogg', 'm4v', 'avi', 'mkv', '3gp'], true);
    }
}

if (! function_exists('image_ratio')) {
    /**
     * Width ÷ height of an image stored on the public disk (cached), so layouts
     * can size a frame to the real artwork instead of cropping it.
     */
    function image_ratio(?string $path, float $default = 1.0): float
    {
        if (! $path || str_starts_with($path, 'http')) {
            return $default;
        }

        return (float) \Illuminate\Support\Facades\Cache::rememberForever('img_ratio:'.$path, function () use ($path, $default) {
            $file = \Illuminate\Support\Facades\Storage::disk('public')->path($path);
            $size = is_file($file) ? @getimagesize($file) : false;

            return $size && $size[1] > 0 ? round($size[0] / $size[1], 4) : $default;
        });
    }
}

if (! function_exists('money')) {
    /**
     * Thousands-separated amount without the currency sign: two decimals only when
     * it has paise ("7,648.50"), none when whole ("7,649") — the storefront's rule.
     */
    function money($amount): string
    {
        $value = round((float) $amount, 2);

        return number_format($value, fmod($value, 1) != 0.0 ? 2 : 0);
    }
}
