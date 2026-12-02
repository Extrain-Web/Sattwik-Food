<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Support\MailConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class SmtpSettingController extends Controller
{
    private const KEYS = [
        'smtp_host',
        'smtp_port',
        'smtp_username',
        'smtp_password',
        'smtp_encryption',
        'smtp_from_email',
        'smtp_from_name',
        'order_admin_emails',
        'order_mail_customer',
        'order_mail_admin',
    ];

    public function edit()
    {
        $settings = SiteSetting::getAll();

        return view('admin.smtp.edit', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'smtp_host' => ['nullable', 'string', 'max:255'],
            'smtp_port' => ['nullable', 'string', 'max:10'],
            'smtp_username' => ['nullable', 'string', 'max:255'],
            'smtp_password' => ['nullable', 'string', 'max:255'],
            'smtp_encryption' => ['nullable', 'in:tls,ssl,none'],
            'smtp_from_email' => ['nullable', 'email', 'max:255'],
            'smtp_from_name' => ['nullable', 'string', 'max:255'],
            'clear_smtp_password' => ['nullable', 'boolean'],
            'order_admin_emails' => ['nullable', 'string', 'max:500', function ($attr, $value, $fail) {
                foreach (preg_split('/[,;\s]+/', (string) $value, -1, PREG_SPLIT_NO_EMPTY) as $email) {
                    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $fail('"'.$email.'" is not a valid email address.');
                    }
                }
            }],
            'order_mail_customer' => ['nullable', 'in:0,1'],
            'order_mail_admin' => ['nullable', 'in:0,1'],
        ]);

        $data['order_mail_customer'] = $request->boolean('order_mail_customer') ? '1' : '0';
        $data['order_mail_admin'] = $request->boolean('order_mail_admin') ? '1' : '0';

        $clearPassword = $request->boolean('clear_smtp_password');

        foreach (self::KEYS as $key) {
            if ($key === 'smtp_password') {
                // Blank keeps the saved password (so it isn't wiped on every save);
                // the "Remove saved password" box clears it unless a new one was typed.
                if (filled($data[$key] ?? null)) {
                    SiteSetting::set($key, $data[$key]);
                } elseif ($clearPassword) {
                    SiteSetting::set($key, null);
                }

                continue;
            }

            SiteSetting::set($key, $data[$key] ?? null);
        }

        return redirect()->route('admin.smtp.edit')->with('status', 'SMTP settings saved.');
    }

    /** Sends a plain test email using the saved settings. */
    public function test(Request $request)
    {
        $data = $request->validate([
            'test_email' => ['required', 'email'],
        ]);

        if (! MailConfig::isConfigured()) {
            return redirect()->route('admin.smtp.edit')->with('error', 'Save your SMTP host, port and credentials first.');
        }

        MailConfig::apply();

        try {
            Mail::raw('This is a test email from your Sattwik Foods website. Your SMTP settings are working correctly.', function ($message) use ($data) {
                $message->to($data['test_email'])->subject('Sattwik Foods SMTP test');
            });

            return redirect()->route('admin.smtp.edit')->with('status', 'Test email sent to '.$data['test_email'].'.');
        } catch (\Throwable $e) {
            return redirect()->route('admin.smtp.edit')->with('error', 'Failed: '.$e->getMessage());
        }
    }
}
