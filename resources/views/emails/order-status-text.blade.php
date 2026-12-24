@php
    $customerName = trim((string) ($order->user_name ?: trim(($order->user?->first_name ?? '') . ' ' . ($order->user?->last_name ?? '')))) ?: 'عميلنا العزيز';
    $governorateAr = $order->governorate?->name_ar ?: $order->governorate?->name_en;
@endphp
{{ $projectName }}
========================================
{{ $meta['titleAr'] }} ({{ $meta['titleEn'] }})
#{{ $order->order_number }}

أهلاً {{ $customerName }}،
{{ $meta['bodyAr'] }}
@if($status === 'cancelled' && filled($notice))
سبب الإلغاء: {{ $notice }}
@endif

رقم الطلب: #{{ $order->order_number }}
رقم الجوال: {{ $order->user_phone ?: '-' }}
عنوان التوصيل: {{ trim(($governorateAr ? "{$governorateAr} - " : '') . ($order->user_address ?? '')) ?: '-' }}
الإجمالي الكلي: {{ number_format((float) $order->total_price, 2) }} ج.م

----------------------------------------
{{ $meta['bodyEn'] }}
@if($status === 'cancelled' && filled($notice))
Reason: {{ $notice }}
@endif
Total: {{ number_format((float) $order->total_price, 2) }} EGP
