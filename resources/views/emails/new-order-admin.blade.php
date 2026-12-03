<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New order {{ $order->order_number }}</title>
</head>
{{-- Inline styles only: email clients strip <style> and external CSS. --}}
<body style="margin:0;padding:0;background:#f4f5f7;font-family:Arial,Helvetica,sans-serif;color:#0f2144;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f5f7;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:6px;overflow:hidden;">
                    <tr>
                        <td style="background:#0f2144;padding:18px 24px;color:#ffffff;font-size:16px;font-weight:bold;">
                            🛒 New order received — Sattwik Foods
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:22px 24px 6px;font-size:14px;line-height:22px;">
                            <div style="font-size:20px;font-weight:bold;">{{ $order->order_number }}</div>
                            <div style="color:#5b6472;font-size:13px;">{{ $order->created_at?->format('d M Y, h:i A') }}</div>
                            <div style="margin-top:10px;">
                                @if ($previousOrders === 0)
                                    <span style="display:inline-block;background:#dcfce7;color:#15803d;border-radius:999px;padding:3px 12px;font-size:12px;font-weight:bold;">New customer</span>
                                @else
                                    <span style="display:inline-block;background:#e0e7ff;color:#3730a3;border-radius:999px;padding:3px 12px;font-size:12px;font-weight:bold;">Returning customer · {{ $previousOrders }} earlier {{ \Illuminate\Support\Str::plural('order', $previousOrders) }}</span>
                                @endif
                            </div>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:12px 24px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;line-height:20px;background:#f7f8fa;border-radius:6px;">
                                <tr><td style="padding:10px 14px 2px;color:#5b6472;width:90px;">Customer</td><td style="padding:10px 14px 2px;font-weight:bold;">{{ $order->name }}</td></tr>
                                <tr><td style="padding:2px 14px;color:#5b6472;">Phone</td><td style="padding:2px 14px;"><a href="tel:{{ $order->phone }}" style="color:#0f2144;">{{ $order->phone }}</a></td></tr>
                                @if ($order->email)
                                    <tr><td style="padding:2px 14px;color:#5b6472;">Email</td><td style="padding:2px 14px;">{{ $order->email }}</td></tr>
                                @endif
                                <tr><td style="padding:2px 14px 10px;color:#5b6472;vertical-align:top;">Address</td><td style="padding:2px 14px 10px;">{{ implode(', ', array_filter([$order->address, $order->area, $order->thana, $order->city])) }}</td></tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:14px 24px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:13px;">
                                @foreach ($order->items as $item)
                                    <tr>
                                        <td style="padding:7px 0;border-bottom:1px solid #eceef1;">{{ $item->product_name }}</td>
                                        <td align="center" style="padding:7px 6px;border-bottom:1px solid #eceef1;white-space:nowrap;">× {{ $item->quantity }}</td>
                                        <td align="right" style="padding:7px 0;border-bottom:1px solid #eceef1;white-space:nowrap;">৳{{ number_format((float) $item->subtotal) }}</td>
                                    </tr>
                                @endforeach
                                <tr>
                                    <td colspan="2" style="padding:10px 0 2px;font-weight:bold;font-size:15px;">Total</td>
                                    <td align="right" style="padding:10px 0 2px;font-weight:bold;font-size:15px;color:#f97316;">৳{{ number_format((float) $order->total) }}</td>
                                </tr>
                                <tr>
                                    <td colspan="3" style="padding:2px 0;color:#5b6472;font-size:12px;">
                                        Payment: {{ $order->manualPayment() ? $order->payment_summary : $order->payment_method_name }}
                                        · Delivery ৳{{ number_format((float) $order->shipping_fee) }}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    @if ($order->notes)
                        <tr>
                            <td style="padding:12px 24px 0;font-size:13px;color:#5b6472;"><strong style="color:#0f2144;">Note:</strong> {{ $order->notes }}</td>
                        </tr>
                    @endif

                    <tr>
                        <td align="center" style="padding:22px 24px 26px;">
                            <a href="{{ route('admin.orders.show', $order) }}" style="display:inline-block;background:#f97316;color:#ffffff;text-decoration:none;padding:11px 26px;border-radius:4px;font-size:14px;font-weight:bold;">Open order in admin</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
