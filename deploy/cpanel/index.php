<?php

/*
 * Sattwik Foods front controller for shared hosting (cPanel).
 * This folder (public_html) is the web root; the Laravel app lives in ./sattwik_app,
 * which the .htaccess files keep closed to visitors.
 *
 * Start-up check first: if the server is missing something, show what to fix
 * instead of a blank "500 Server Error". Written in old-PHP-safe syntax on purpose.
 */
call_user_func(function () {
    $app = __DIR__ . '/sattwik_app';
    $problems = array();

    if (version_compare(PHP_VERSION, '8.2.0', '<')) {
        $problems[] = array(
            'PHP ' . PHP_VERSION . ' চলছে — এই সাইটে PHP 8.2 বা 8.3 লাগবে।',
            'cPanel → "Select PHP Version" / "MultiPHP Manager" → এই ডোমেইনের জন্য PHP 8.3 (বা 8.2) বেছে Apply করুন।',
        );
    }

    $extensions = array('pdo_sqlite', 'mbstring', 'openssl', 'fileinfo', 'tokenizer', 'ctype', 'dom', 'curl', 'json');
    foreach ($extensions as $ext) {
        if (! extension_loaded($ext)) {
            $problems[] = array(
                'PHP extension "' . $ext . '" বন্ধ আছে।',
                'cPanel → "Select PHP Version" → Extensions ট্যাবে "' . $ext . '" এ টিক দিন।',
            );
        }
    }

    if (! is_file($app . '/vendor/autoload.php') || ! is_file($app . '/.env')) {
        $problems[] = array(
            'sattwik_app ফোল্ডার বা তার .env ফাইল পাওয়া যাচ্ছে না।',
            'জিপটা সরাসরি public_html এর ভেতরে Extract করুন, যাতে public_html/index.php আর public_html/sattwik_app একই জায়গায় থাকে। File Manager → Settings → "Show Hidden Files" চালু করে .env আছে কিনা দেখুন।',
        );
    } else {
        $writable = array('storage', 'storage/framework', 'storage/framework/sessions', 'storage/framework/views', 'storage/framework/cache', 'storage/framework/cache/data', 'storage/logs', 'bootstrap/cache', 'database', 'database/database.sqlite');
        foreach ($writable as $path) {
            if (file_exists($app . '/' . $path) && ! is_writable($app . '/' . $path)) {
                $problems[] = array(
                    'sattwik_app/' . $path . ' এ লেখা যাচ্ছে না (permission)।',
                    'File Manager → ফোল্ডারে ডান-ক্লিক → Change Permissions → 755 (ফাইল হলে 644), "Recurse into subdirectories" টিক দিয়ে।',
                );
            }
        }
        if (is_dir(__DIR__ . '/storage') && ! is_writable(__DIR__ . '/storage')) {
            $problems[] = array(
                'public_html/storage এ লেখা যাচ্ছে না, তাই প্রোডাক্টের ছবি আপলোড হবে না।',
                'File Manager → public_html/storage এ ডান-ক্লিক → Change Permissions → 755, "Recurse into subdirectories" টিক দিয়ে।',
            );
        }
    }

    if (! $problems) {
        return;
    }

    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Sattwik Foods — setup needed</title><style>body{font-family:system-ui,sans-serif;background:#fff8ec;color:#222;margin:0;padding:24px}'
        . '.box{max-width:720px;margin:40px auto;background:#fff;border:1px solid #e9d29a;border-radius:14px;padding:24px}'
        . 'h1{color:#a51d2d;font-size:22px;margin:0 0 6px}li{margin:12px 0}b{display:block}small{color:#555}</style></head><body><div class="box">'
        . '<h1>সাইট চালু করার আগে এগুলো ঠিক করুন</h1><small>Sattwik Foods setup check — fix these in cPanel, then reload this page.</small><ol>';
    foreach ($problems as $p) {
        echo '<li><b>' . htmlspecialchars($p[0]) . '</b>' . htmlspecialchars($p[1]) . '</li>';
    }
    echo '</ol></div></body></html>';
    exit;
});

define('LARAVEL_START', microtime(true));

if (file_exists($maintenance = __DIR__ . '/sattwik_app/storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__ . '/sattwik_app/vendor/autoload.php';

/** @var \Illuminate\Foundation\Application $app */
$app = require_once __DIR__ . '/sattwik_app/bootstrap/app.php';

// public_html is the public folder (build/, images/, storage/ live here).
$app->usePublicPath(__DIR__);

$app->handleRequest(\Illuminate\Http\Request::capture());
