<!DOCTYPE html>
<html lang="{{ $isAr ? 'ar' : 'en' }}" dir="{{ $isAr ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $isAr ? "تأكيد طلبك #{$order->order_number}" : "Order Confirmation #{$order->order_number}" }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Alexandria:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body style="margin:0;padding:0;background-color:#f4f5f7;font-family:'Alexandria',Arial,Helvetica,sans-serif;color:#111827;">
@php
    $logoPath = public_path('mainlogo-dark.png');
    $logoSrc = (isset($message) && is_file($logoPath))
        ? $message->embed($logoPath)
        : asset('mainlogo-dark.png');

    $customerName = trim((string) ($order->user_name ?: trim(($order->user?->first_name ?? '') . ' ' . ($order->user?->last_name ?? ''))))
        ?: ($isAr ? 'عميلنا العزيز' : 'Valued Customer');

    $governorateName = $isAr
        ? ($order->governorate?->name_ar ?: $order->governorate?->name_en)
        : ($order->governorate?->name_en ?: $order->governorate?->name_ar);

    $itemsSubtotal = 0.0;
    foreach ($order->items as $item) {
        $itemsSubtotal += (int) ($item->pivot->quantity ?? 0) * (float) ($item->pivot->price ?? 0);
    }

    $subtotal = (float) (($order->subtotal ?? 0) > 0 ? $order->subtotal : $itemsSubtotal);
    $discountAmount = (float) ($order->discount_amount ?? 0);
    $taxAmount = (float) ($order->tax_amount ?? 0);
    $shippingAmount = (float) ($order->shipping_amount ?? max(0, (float) $order->total_price - $subtotal + $discountAmount - $taxAmount));
    $currency = $isAr ? 'ج.م' : 'EGP';
    $currencyFull = $isAr ? 'جنيه مصري' : 'EGP';
    $alignStart = $isAr ? 'right' : 'left';
    $alignEnd = $isAr ? 'left' : 'right';
    $dir = $isAr ? 'rtl' : 'ltr';
@endphp
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f4f5f7;padding:32px 14px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;background-color:#ffffff;border-radius:14px;overflow:hidden;box-shadow:0 6px 24px rgba(17,24,39,0.08);border:1px solid #e5e7eb;">
                <!-- Brand Header -->
                <tr>
                    <td align="center" style="background-color:#121316;padding:26px 24px;border-bottom:4px solid #D9141E;">
                        <img src="{{ $logoSrc }}" alt="{{ $projectName }}" style="height:56px;width:auto;max-width:190px;display:block;margin:0 auto 10px;border:0;outline:none;">
                        <p style="margin:0;font-size:12px;letter-spacing:1.2px;color:#d1d5db;text-transform:uppercase;">{{ $projectName }} &bull; SPORTSWEAR &amp; EQUIPMENT</p>
                    </td>
                </tr>

                <!-- Confirmation Intro -->
                <tr>
                    <td dir="{{ $dir }}" align="{{ $alignStart }}" style="padding:28px 26px 22px;text-align:{{ $alignStart }};">
                        <div style="margin:0 0 14px;">
                            <span style="display:inline-block;padding:6px 14px;border-radius:999px;font-size:12px;font-weight:700;background-color:#D1FAE5;color:#047857;border:1px solid #A7F3D0;">
                                {{ $isAr ? 'تم استلام الطلب بنجاح' : 'Order Received' }}
                            </span>
                        </div>

                        <h1 style="margin:0 0 10px;font-size:21px;line-height:1.45;color:#111827;">
                            {{ $isAr ? 'شكراً لطلبك من موسى ستور!' : 'Thank you for your order with Mousa Store!' }}
                        </h1>

                        <p style="margin:0 0 8px;font-size:15px;font-weight:600;color:#1f2937;">
                            {{ $isAr ? "أهلاً {$customerName}،" : "Hello {$customerName}," }}
                        </p>

                        <p style="margin:0 0 18px;font-size:14px;line-height:1.75;color:#374151;">
                            {{ $isAr
                                ? 'تم تسجيل طلبك بنجاح وجاري مراجعته وتجهيزه. فيما يلي كامل تفاصيل الطلب الخاص بك:'
                                : 'Your order has been successfully placed and is now being reviewed by our team. Here is a summary of your order:' }}
                        </p>

                        <!-- Prominent Order Number Box -->
                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#121316;border-radius:10px;margin-bottom:18px;">
                            <tr>
                                <td style="padding:16px 18px;text-align:center;">
                                    <div style="font-size:12px;color:#9ca3af;margin-bottom:4px;">
                                        {{ $isAr ? 'رقم الطلب الخاص بك' : 'Your Order Number' }}
                                    </div>
                                    <div style="font-size:20px;font-weight:700;color:#ffffff;letter-spacing:1px;direction:ltr;">
                                        #{{ $order->order_number }}
                                    </div>
                                </td>
                            </tr>
                        </table>

                        <!-- Payment Method & Reference Code -->
                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;margin-bottom:18px;">
                            <tr>
                                <td style="padding:14px 16px;">
                                    <table role="presentation" width="100%" cellspacing="0" cellpadding="4">
                                        <tr>
                                            <td style="font-size:13px;color:#6b7280;width:38%;">{{ $isAr ? 'تاريخ الطلب' : 'Order Date' }}</td>
                                            <td style="font-size:13px;color:#111827;direction:ltr;text-align:{{ $alignEnd }};">{{ $order->created_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:13px;color:#6b7280;">{{ $isAr ? 'طريقة الدفع' : 'Payment Method' }}</td>
                                            <td style="font-size:13px;font-weight:700;color:#111827;text-align:{{ $alignEnd }};">{{ $paymentInfo['method_label'] }}</td>
                                        </tr>
                                        @if($paymentInfo['reference_code'])
                                            <tr>
                                                <td style="font-size:13px;color:#6b7280;">{{ $isAr ? 'الكود المرجعي للدفع' : 'Payment Reference Code' }}</td>
                                                <td style="font-size:14px;font-weight:700;color:#D9141E;direction:ltr;text-align:{{ $alignEnd }};">{{ $paymentInfo['reference_code'] }}</td>
                                            </tr>
                                        @endif
                                        <tr>
                                            <td style="font-size:13px;color:#6b7280;">{{ $isAr ? 'رقم الجوال' : 'Phone Number' }}</td>
                                            <td style="font-size:13px;color:#111827;direction:ltr;text-align:{{ $alignEnd }};">{{ $order->user_phone ?: '—' }}</td>
                                        </tr>
                                        <tr>
                                            <td style="font-size:13px;color:#6b7280;vertical-align:top;">{{ $isAr ? 'عنوان التوصيل' : 'Shipping Address' }}</td>
                                            <td style="font-size:13px;color:#111827;line-height:1.6;">
                                                {{ trim(($governorateName ? "{$governorateName} - " : '') . ($order->user_address ?? '')) ?: '—' }}
                                            </td>
                                        </tr>
                                    </table>
                                    @if($paymentInfo['payment_url'])
                                        <div style="margin-top:12px;text-align:center;">
                                            <a href="{{ $paymentInfo['payment_url'] }}" style="display:inline-block;padding:10px 20px;background-color:#D9141E;color:#ffffff;font-size:13px;font-weight:700;text-decoration:none;border-radius:8px;">
                                                {{ $isAr ? 'إكمال الدفع الآن' : 'Complete Payment Now' }}
                                            </a>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        </table>

                        <!-- Ordered Items Table -->
                        @if($order->items->isNotEmpty())
                            <h2 style="margin:0 0 10px;font-size:15px;font-weight:700;color:#111827;">
                                {{ $isAr ? 'المنتجات المطلوبة' : 'Order Items' }}
                            </h2>
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border:1px solid #e5e7eb;border-radius:10px;overflow:hidden;border-collapse:collapse;margin-bottom:16px;">
                                <tr style="background-color:#f3f4f6;">
                                    <th align="{{ $alignStart }}" style="padding:10px 12px;font-size:12px;font-weight:700;color:#4b5563;border-bottom:1px solid #e5e7eb;">{{ $isAr ? 'المنتج' : 'Product' }}</th>
                                    <th align="center" style="padding:10px 8px;font-size:12px;font-weight:700;color:#4b5563;border-bottom:1px solid #e5e7eb;">{{ $isAr ? 'الكمية' : 'Qty' }}</th>
                                    <th align="{{ $alignEnd }}" style="padding:10px 12px;font-size:12px;font-weight:700;color:#4b5563;border-bottom:1px solid #e5e7eb;">{{ $isAr ? 'الإجمالي' : 'Total' }}</th>
                                </tr>
                                @foreach($order->items as $item)
                                    @php
                                        $qty = (int) ($item->pivot->quantity ?? 0);
                                        $unitPrice = (float) ($item->pivot->price ?? 0);
                                        $lineTotal = $qty * $unitPrice;
                                        $productName = $isAr
                                            ? ($item->product?->name_ar ?: ($item->product?->name_en ?: 'منتج'))
                                            : ($item->product?->name_en ?: ($item->product?->name_ar ?: 'Product'));
                                        $attrs = \App\Service\ProductHelper::getAttributesString($item, $locale);
                                        $itemImageSrc = \App\Mail\OrderStatusMail::resolveItemImageSrc($item, $message ?? null);
                                        $imgPadSide = $isAr ? 'padding-left:10px;' : 'padding-right:10px;';
                                    @endphp
                                    <tr>
                                        <td align="{{ $alignStart }}" style="padding:10px 12px;font-size:13px;color:#111827;border-bottom:1px solid #f3f4f6;">
                                            <table role="presentation" cellspacing="0" cellpadding="0" style="border-collapse:collapse;">
                                                <tr>
                                                    <td valign="middle" style="{{ $imgPadSide }}">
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
                                        <td align="{{ $alignEnd }}" style="padding:10px 12px;font-size:13px;font-weight:600;color:#111827;border-bottom:1px solid #f3f4f6;white-space:nowrap;">{{ number_format($lineTotal, 2) }} {{ $currency }}</td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif

                        <!-- Totals Breakdown -->
                        <table role="presentation" width="100%" cellspacing="0" cellpadding="5" style="background-color:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;margin-bottom:20px;">
                            <tr>
                                <td style="padding:10px 16px 4px;font-size:13px;color:#6b7280;">{{ $isAr ? 'المجموع الفرعي' : 'Subtotal' }}</td>
                                <td align="{{ $alignEnd }}" style="padding:10px 16px 4px;font-size:13px;color:#111827;font-weight:600;">{{ number_format($subtotal, 2) }} {{ $currency }}</td>
                            </tr>
                            @if($discountAmount > 0)
                                <tr>
                                    <td style="padding:4px 16px;font-size:13px;color:#059669;">
                                        {{ $isAr ? 'الخصم' : 'Discount' }} {{ $order->coupon_code ? "({$order->coupon_code})" : '' }}
                                    </td>
                                    <td align="{{ $alignEnd }}" style="padding:4px 16px;font-size:13px;color:#059669;font-weight:600;">- {{ number_format($discountAmount, 2) }} {{ $currency }}</td>
                                </tr>
                            @endif
                            @if($taxAmount > 0)
                                <tr>
                                    <td style="padding:4px 16px;font-size:13px;color:#6b7280;">{{ $isAr ? 'الضريبة' : 'Tax' }}</td>
                                    <td align="{{ $alignEnd }}" style="padding:4px 16px;font-size:13px;color:#111827;font-weight:600;">{{ number_format($taxAmount, 2) }} {{ $currency }}</td>
                                </tr>
                            @endif
                            <tr>
                                <td style="padding:4px 16px;font-size:13px;color:#6b7280;">{{ $isAr ? 'رسوم الشحن' : 'Shipping' }}</td>
                                <td align="{{ $alignEnd }}" style="padding:4px 16px;font-size:13px;color:#111827;font-weight:600;">{{ number_format($shippingAmount, 2) }} {{ $currency }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 16px 12px;font-size:15px;font-weight:700;color:#111827;border-top:1px solid #e5e7eb;">{{ $isAr ? 'الإجمالي الكلي' : 'Total' }}</td>
                                <td align="{{ $alignEnd }}" style="padding:10px 16px 12px;font-size:16px;font-weight:700;color:#D9141E;border-top:1px solid #e5e7eb;">{{ number_format((float) $order->total_price, 2) }} {{ $currencyFull }}</td>
                            </tr>
                        </table>

                        <!-- Direct Order Tracking CTA -->
                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#fff5f5;border:1px solid #fecaca;border-radius:10px;">
                            <tr>
                                <td style="padding:18px;text-align:center;">
                                    <p style="margin:0 0 12px;font-size:13px;line-height:1.7;color:#374151;">
                                        @if($isAr)
                                            يمكنك متابعة حالة طلبك في أي وقت ومن أي جهاز عبر صفحة الطلبات باستخدام رقم الطلب (<strong>#{{ $order->order_number }}</strong>) مع رقم الهاتف أو البريد الإلكتروني المسجّل في الطلب.
                                        @else
                                            You can track your order status anytime from any device on the Orders page using your order number (<strong>#{{ $order->order_number }}</strong>) with your phone number or email address.
                                        @endif
                                    </p>
                                    <a href="{{ $trackOrdersUrl }}" style="display:inline-block;padding:12px 26px;background-color:#D9141E;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;border-radius:8px;">
                                        {{ $isAr ? 'تتبع طلبك الآن' : 'Track Your Order' }}
                                    </a>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- Footer -->
                <tr>
                    <td align="center" style="background-color:#121316;padding:18px 20px;font-size:12px;color:#9ca3af;border-top:1px solid #2e3038;">
                        <div style="margin-bottom:6px;">
                            <a href="{{ rtrim((string) config('app.frontend_url', 'https://mousa-store-sooty.vercel.app'), '/') }}" style="color:#ffffff;text-decoration:none;font-weight:600;">{{ $projectName }}</a>
                        </div>
                        <div>&copy; {{ date('Y') }} {{ $projectName }}. All rights reserved.</div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
