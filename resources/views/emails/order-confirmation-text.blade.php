@php
    $isAr = $locale !== 'en';
    $customerName = trim((string) ($order->user_name ?: trim(($order->user?->first_name ?? '') . ' ' . ($order->user?->last_name ?? ''))))
        ?: ($isAr ? 'عميلنا العزيز' : 'Valued Customer');
    $governorateName = $isAr
        ? ($order->governorate?->name_ar ?: $order->governorate?->name_en)
        : ($order->governorate?->name_en ?: $order->governorate?->name_ar);
    $currency = $isAr ? 'ج.م' : 'EGP';
@endphp
{{ $projectName }}
========================================
{{ $isAr ? 'تأكيد استلام طلبك' : 'Order Confirmation' }}: #{{ $order->order_number }}

{{ $isAr ? "أهلاً {$customerName}،" : "Hello {$customerName}," }}
{{ $isAr ? 'تم استلام طلبك بنجاح وجاري مراجعته وتجهيزه.' : 'Thank you for your order with Mousa Store! Your order has been received.' }}

{{ $isAr ? 'طريقة الدفع' : 'Payment Method' }}: {{ $paymentInfo['method_label'] }}
@if($paymentInfo['reference_code'])
{{ $isAr ? 'الكود المرجعي للدفع' : 'Payment Reference Code' }}: {{ $paymentInfo['reference_code'] }}
@endif
{{ $isAr ? 'رقم الجوال' : 'Phone' }}: {{ $order->user_phone ?: '-' }}
{{ $isAr ? 'عنوان التوصيل' : 'Address' }}: {{ trim(($governorateName ? "{$governorateName} - " : '') . ($order->user_address ?? '')) ?: '-' }}

@if($order->items->isNotEmpty())
{{ $isAr ? 'المنتجات:' : 'Items:' }}
@foreach($order->items as $item)
@php
    $qty = (int) ($item->pivot->quantity ?? 0);
    $unitPrice = (float) ($item->pivot->price ?? 0);
    $productName = $isAr
        ? ($item->product?->name_ar ?: ($item->product?->name_en ?: 'منتج'))
        : ($item->product?->name_en ?: ($item->product?->name_ar ?: 'Product'));
@endphp
- {{ $productName }} x{{ $qty }} = {{ number_format($qty * $unitPrice, 2) }} {{ $currency }}
@endforeach
@endif

{{ $isAr ? 'الإجمالي الكلي' : 'Total' }}: {{ number_format((float) $order->total_price, 2) }} {{ $currency }}

{{ $isAr ? 'تتبع طلبك:' : 'Track Your Order:' }} {{ $trackOrdersUrl }}
