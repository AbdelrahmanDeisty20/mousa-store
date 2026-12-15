<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $meta['subject'] }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Alexandria:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body style="margin:0;padding:0;background-color:#f4f5f7;font-family:'Alexandria',Arial,Helvetica,sans-serif;color:#111827;">
@php
    $logoPath = public_path('mainlogo-dark.png');
    $logoSrc = (isset($message) && is_file($logoPath))
        ? $message->embed($logoPath)
        : asset('mainlogo-dark.png');

    $customerName = trim((string) ($order->user_name ?: trim(($order->user?->first_name ?? '') . ' ' . ($order->user?->last_name ?? '')))) ?: 'عميلنا العزيز';
    $governorateAr = $order->governorate?->name_ar ?: $order->governorate?->name_en;
    $governorateEn = $order->governorate?->name_en ?: $order->governorate?->name_ar;

    $itemsSubtotal = 0.0;
    foreach ($order->items as $item) {
        $itemsSubtotal += (int) ($item->pivot->quantity ?? 0) * (float) ($item->pivot->price ?? 0);
    }

    $subtotal = (float) (($order->subtotal ?? 0) > 0 ? $order->subtotal : $itemsSubtotal);
    $discountAmount = (float) ($order->discount_amount ?? 0);
    $taxAmount = (float) ($order->tax_amount ?? 0);
    $shippingAmount = (float) ($order->shipping_amount ?? max(0, (float) $order->total_price - $subtotal + $discountAmount - $taxAmount));
    $storeUrl = rtrim((string) config('app.url', ''), '/');
@endphp
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f4f5f7;padding:32px 14px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;background-color:#ffffff;border-radius:14px;overflow:hidden;box-shadow:0 6px 24px rgba(17,24,39,0.08);border:1px solid #e5e7eb;">
                <!-- Header with Store Logo -->
                <tr>
                    <td align="center" style="background-color:#121316;padding:26px 24px;border-bottom:4px solid #D9141E;">
                        <img src="{{ $logoSrc }}" alt="{{ $projectName }}" style="height:56px;width:auto;max-width:190px;display:block;margin:0 auto 10px;border:0;outline:none;">
                        <p style="margin:0;font-size:12px;letter-spacing:1.2px;color:#d1d5db;text-transform:uppercase;">{{ $projectName }} &bull; SPORTSWEAR &amp; EQUIPMENT</p>
                    </td>
                </tr>

                <!-- Arabic Status & Summary Section -->
                <tr>
                    <td dir="rtl" align="right" style="padding:28px 26px 20px;text-align:right;">
                        <div style="margin:0 0 14px;">
                            <span style="display:inline-block;padding:6px 14px;border-radius:999px;font-size:12px;font-weight:700;background-color:{{ $meta['badgeBg'] }};color:{{ $meta['badgeText'] }};border:1px solid {{ $meta['badgeBorder'] }};">
                                {{ $meta['badgeAr'] }}
                            </span>
                        </div>

                        <h1 style="margin:0 0 10px;font-size:21px;line-height:1.45;color:#111827;">
                            {{ $meta['titleAr'] }}
                        </h1>

                        <p style="margin:0 0 8px;font-size:15px;font-weight:600;color:#1f2937;">
                            أهلاً {{ $customerName }}،
                        </p>

                        <p style="margin:0 0 18px;font-size:14px;line-height:1.8;color:#374151;">
                            {{ $meta['bodyAr'] }}
                        </p>

                        @if($status === 'cancelled' && filled($notice))
                            <div style="margin:0 0 18px;padding:14px 16px;background-color:#fef2f2;border-right:4px solid #D9141E;border-radius:8px;">
                                <p style="margin:0 0 4px;font-size:13px;font-weight:700;color:#991b1b;">سبب الإلغاء:</p>
                                <p style="margin:0;font-size:13px;line-height:1.6;color:#7f1d1d;">{{ $notice }}</p>
                            </div>
                        @endif

                        <!-- Order Info Card -->
                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;margin-bottom:20px;">
                            <tr>
                                <td style="padding:14px 16px;">
                                    <table role="presentation" width="100%" cellspacing="0" cellpadding="4">
                                        <tr>
                                            <td style="font-size:13px;color:#6b7280;width:36%;">رقم الطلب</td>
                                            <td style="font-size:13px;font-weight:700;color:#111827;direction:ltr;text-align:left;">#{{ $order->order_number }}</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:13px;color:#6b7280;">تاريخ الطلب</td>
                                            <td style="font-size:13px;color:#111827;direction:ltr;text-align:left;">{{ $order->created_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:13px;color:#6b7280;">رقم الجوال</td>
                                            <td style="font-size:13px;color:#111827;direction:ltr;text-align:left;">{{ $order->user_phone ?: '—' }}</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:13px;color:#6b7280;vertical-align:top;">عنوان التوصيل</td>
                                            <td style="font-size:13px;color:#111827;line-height:1.6;">
                                                {{ trim(($governorateAr ? "{$governorateAr} - " : '') . ($order->user_address ?? '')) ?: '—' }}
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>

                        <!-- Ordered Items Table -->
                        @if($order->items->isNotEmpty())
                            <h2 style="margin:0 0 10px;font-size:15px;font-weight:700;color:#111827;">المنتجات المطلوبة</h2>
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border:1px solid #e5e7eb;border-radius:10px;overflow:hidden;border-collapse:collapse;margin-bottom:16px;">
                                <tr style="background-color:#f3f4f6;">
                                    <th align="right" style="padding:10px 12px;font-size:12px;font-weight:700;color:#4b5563;border-bottom:1px solid #e5e7eb;">المنتج</th>
                                    <th align="center" style="padding:10px 8px;font-size:12px;font-weight:700;color:#4b5563;border-bottom:1px solid #e5e7eb;">الكمية</th>
                                    <th align="left" style="padding:10px 12px;font-size:12px;font-weight:700;color:#4b5563;border-bottom:1px solid #e5e7eb;">الإجمالي</th>
                                </tr>
                                @foreach($order->items as $item)
                                    @php
                                        $qty = (int) ($item->pivot->quantity ?? 0);
                                        $unitPrice = (float) ($item->pivot->price ?? 0);
                                        $lineTotal = $qty * $unitPrice;
                                        $productName = $item->product?->name_ar ?: ($item->product?->name_en ?: 'منتج');
                                        $attrs = \App\Service\ProductHelper::getAttributesString($item, 'ar');
                                        $itemImageSrc = \App\Mail\OrderStatusMail::resolveItemImageSrc($item, $message ?? null);
                                    @endphp
                                    <tr>
                                        <td align="right" style="padding:10px 12px;font-size:13px;color:#111827;border-bottom:1px solid #f3f4f6;">
                                            <table role="presentation" cellspacing="0" cellpadding="0" style="border-collapse:collapse;">
                                                <tr>
                                                    <td valign="middle" style="padding-left:10px;">
                                                        @if($itemImageSrc)
                                                            <img src="{{ $itemImageSrc }}" alt="{{ $productName }}" width="54" height="54" style="width:54px;height:54px;object-fit:cover;border-radius:8px;border:1px solid #e5e7eb;display:block;background-color:#f9fafb;">
                                                        @else
                                                            <div style="width:54px;height:54px;line-height:54px;text-align:center;border-radius:8px;border:1px solid #e5e7eb;background-color:#f3f4f6;color:#6b7280;font-size:12px;font-weight:700;">MS</div>
                                                        @endif
                                                    </td>
                                                    <td valign="middle">
                                                        <div style="font-weight:600;color:#111827;line-height:1.45;">{{ $productName }}</div>
                                                        @if($attrs !== '')
                                                            <div style="font-size:11px;color:#6b7280;margin-top:2px;">{{ $attrs }}</div>
                                                        @endif
                                                    </td>
                                                </tr>
                                            </table>
                                        </td>
                                        <td align="center" style="padding:10px 8px;font-size:13px;color:#374151;border-bottom:1px solid #f3f4f6;">{{ $qty }}</td>
                                        <td align="left" style="padding:10px 12px;font-size:13px;font-weight:600;color:#111827;border-bottom:1px solid #f3f4f6;white-space:nowrap;">{{ number_format($lineTotal, 2) }} ج.م</td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif

                        <!-- Order Totals Breakdown -->
                        <table role="presentation" width="100%" cellspacing="0" cellpadding="5" style="background-color:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;">
                            <tr>
                                <td style="padding:10px 16px 4px;font-size:13px;color:#6b7280;">المجموع الفرعي</td>
                                <td align="left" style="padding:10px 16px 4px;font-size:13px;color:#111827;font-weight:600;">{{ number_format($subtotal, 2) }} ج.م</td>
                            </tr>
                            @if($discountAmount > 0)
                                <tr>
                                    <td style="padding:4px 16px;font-size:13px;color:#059669;">
                                        الخصم {{ $order->coupon_code ? "({$order->coupon_code})" : '' }}
                                    </td>
                                    <td align="left" style="padding:4px 16px;font-size:13px;color:#059669;font-weight:600;">- {{ number_format($discountAmount, 2) }} ج.م</td>
                                </tr>
                            @endif
                            @if($taxAmount > 0)
                                <tr>
                                    <td style="padding:4px 16px;font-size:13px;color:#6b7280;">الضريبة</td>
                                    <td align="left" style="padding:4px 16px;font-size:13px;color:#111827;font-weight:600;">{{ number_format($taxAmount, 2) }} ج.م</td>
                                </tr>
                            @endif
                            <tr>
                                <td style="padding:4px 16px;font-size:13px;color:#6b7280;">رسوم الشحن</td>
                                <td align="left" style="padding:4px 16px;font-size:13px;color:#111827;font-weight:600;">{{ number_format($shippingAmount, 2) }} ج.م</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 16px 12px;font-size:15px;font-weight:700;color:#111827;border-top:1px solid #e5e7eb;">الإجمالي الكلي</td>
                                <td align="left" style="padding:10px 16px 12px;font-size:16px;font-weight:700;color:{{ $meta['accentColor'] }};border-top:1px solid #e5e7eb;">{{ number_format((float) $order->total_price, 2) }} جنيه مصري</td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <tr>
                    <td style="padding:0 26px;">
                        <hr style="border:none;border-top:1px solid #e5e7eb;margin:0;">
                    </td>
                </tr>

                <!-- English Summary Section -->
                <tr>
                    <td dir="ltr" align="left" style="padding:20px 26px 26px;text-align:left;">
                        <div style="margin:0 0 10px;">
                            <span style="display:inline-block;padding:4px 12px;border-radius:999px;font-size:11px;font-weight:700;background-color:{{ $meta['badgeBg'] }};color:{{ $meta['badgeText'] }};border:1px solid {{ $meta['badgeBorder'] }};">
                                {{ $meta['badgeEn'] }}
                            </span>
                        </div>
                        <h3 style="margin:0 0 8px;font-size:16px;color:#111827;">{{ $meta['titleEn'] }}</h3>
                        <p style="margin:0 0 10px;font-size:13px;line-height:1.65;color:#4b5563;">
                            {{ $meta['bodyEn'] }}
                        </p>
                        @if($status === 'cancelled' && filled($notice))
                            <p style="margin:0 0 10px;font-size:12px;color:#991b1b;">
                                <strong>Reason:</strong> {{ $notice }}
                            </p>
                        @endif
                        <p style="margin:0;font-size:12px;color:#6b7280;">
                            <strong>Order:</strong> #{{ $order->order_number }}
                            @if($governorateEn)
                                &bull; <strong>Governorate:</strong> {{ $governorateEn }}
                            @endif
                            &bull; <strong>Total:</strong> {{ number_format((float) $order->total_price, 2) }} EGP
                        </p>
                    </td>
                </tr>

                <!-- Footer -->
                <tr>
                    <td align="center" style="background-color:#121316;padding:18px 20px;font-size:12px;color:#9ca3af;border-top:1px solid #2e3038;">
                        @if($storeUrl !== '')
                            <div style="margin-bottom:6px;">
                                <a href="{{ $storeUrl }}" style="color:#ffffff;text-decoration:none;font-weight:600;">{{ $projectName }}</a>
                            </div>
                        @endif
                        <div>&copy; {{ date('Y') }} {{ $projectName }}. All rights reserved.</div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
