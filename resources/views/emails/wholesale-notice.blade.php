<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $heading }}</title>
</head>
<body style="margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f4f6f9; color: #1e293b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #f4f6f9; padding: 40px 15px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" style="max-width: 560px; background-color: #ffffff; border-radius: 16px; overflow: hidden; border: 1px solid #e2e8f0;">
                    <tr>
                        <td style="background-color: #0F172A; padding: 26px 30px; text-align: center;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 28px; font-weight: 800; letter-spacing: 0.5px;">Sattwik Foods</h1>
                            <p style="margin: 4px 0 0 0; color: #94a3b8; font-size: 12px; letter-spacing: 1.5px; text-transform: uppercase;">Wholesale</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 35px 32px;">
                            <h2 style="margin: 0 0 18px 0; color: #0F172A; font-size: 20px; font-weight: 600;">{{ $heading }}</h2>
                            @foreach ($lines as $line)
                                <p style="margin: 0 0 16px 0; color: #475569; font-size: 15px; line-height: 1.6;">{{ $line }}</p>
                            @endforeach

                            @if ($order)
                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin: 8px 0 20px 0; border-collapse: collapse; font-size: 14px;">
                                    <tr style="background-color: #f8fafc; color: #64748b; font-size: 12px; text-transform: uppercase;">
                                        <th align="left" style="padding: 8px 10px;">Product</th>
                                        <th align="right" style="padding: 8px 10px;">Cases</th>
                                        <th align="right" style="padding: 8px 10px;">Subtotal</th>
                                    </tr>
                                    @foreach ($order->items as $item)
                                        <tr style="border-top: 1px solid #e2e8f0;">
                                            <td style="padding: 8px 10px; color: #0F172A;">{{ $item->product_name }}<br><span style="color: #94a3b8; font-size: 12px;">{{ number_format($item->units) }} {{ $item->sales_unit }} × ৳{{ number_format((float) $item->unit_price, 2) }}</span></td>
                                            <td align="right" style="padding: 8px 10px; color: #475569;">{{ $item->cases }}</td>
                                            <td align="right" style="padding: 8px 10px; color: #0F172A;">৳{{ number_format((float) $item->subtotal, 2) }}</td>
                                        </tr>
                                    @endforeach
                                    <tr style="border-top: 2px solid #e2e8f0;">
                                        <td style="padding: 10px; font-weight: 700; color: #0F172A;">Total</td>
                                        <td align="right" style="padding: 10px; color: #475569;">{{ $order->total_cases }}</td>
                                        <td align="right" style="padding: 10px; font-weight: 700; color: #ea580c;">৳{{ number_format((float) $order->total, 2) }}</td>
                                    </tr>
                                </table>
                                <p style="margin: 0 0 16px 0; color: #64748b; font-size: 13px; line-height: 1.5;">Delivery to: {{ $order->address }}@if ($order->city), {{ $order->city }}@endif</p>
                            @endif

                            @if ($button)
                                <p style="margin: 24px 0; text-align: center;">
                                    <a href="{{ $button[1] }}" style="display: inline-block; background-color: #F97316; color: #ffffff; text-decoration: none; font-weight: 600; font-size: 15px; padding: 12px 26px; border-radius: 10px;">{{ $button[0] }}</a>
                                </p>
                            @endif

                            <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 24px 0;">
                            <p style="margin: 0; color: #94a3b8; font-size: 12px; line-height: 1.5; text-align: center;">
                                This is an automated email from Sattwik Foods. Please do not reply directly to this message.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color: #f8fafc; padding: 18px 30px; text-align: center; border-top: 1px solid #e2e8f0;">
                            <p style="margin: 0; color: #64748b; font-size: 12px;">&copy; {{ date('Y') }} Sattwik Foods. All rights reserved.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
