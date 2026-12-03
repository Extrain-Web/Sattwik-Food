<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('web')->group(base_path('routes/admin.php'));
            // Landing pages (/{slug}) last, after every other route.
            Route::middleware('web')->group(base_path('routes/landing.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'wholesaler' => \App\Http\Middleware\EnsureUserIsWholesaler::class,
        ]);

        // Changing a password signs the account out on every other device.
        $middleware->web(append: [
            \Illuminate\Session\Middleware\AuthenticateSession::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'checkout/webhook',
            'api/steadfast/webhook',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // The whole form was bigger than the server's post_max_size (common on cPanel: 8 MB),
        // so PHP dropped it. Send the admin back with a clear message instead of a bare 413 page.
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, \Illuminate\Http\Request $request) {
            $message = 'ফাইলগুলো একসাথে খুব বড় ('.ini_get('post_max_size').'-এর বেশি), তাই সার্ভার নেয়নি। কম ছবি দিয়ে বা ছোট ছবি দিয়ে আবার চেষ্টা করুন।';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 413);
            }

            // Sessions have not started yet at this point, so a flash message would be lost: show a small page.
            return response('<!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ফাইল খুব বড়</title></head>'
                .'<body style="font-family:system-ui,sans-serif;background:#fff8ec;margin:0;padding:24px">'
                .'<div style="max-width:560px;margin:60px auto;background:#fff;border:1px solid #e9d29a;border-radius:14px;padding:24px">'
                .'<h1 style="color:#a51d2d;font-size:20px;margin:0 0 10px">আপলোড হয়নি</h1><p>'.e($message).'</p>'
                .'<p><a href="javascript:history.back()" style="color:#a51d2d;font-weight:600">← আগের পেজে ফিরে যান</a></p></div></body></html>', 413);
        });
    })->create();
