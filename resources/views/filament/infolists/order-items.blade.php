@php
    use App\Filament\Resources\ProductResource;
    use App\Filament\Support\AdminAccess;
    use App\Filament\Support\MediaField;
    use App\Models\Setting;
    use App\Service\ProductHelper;

    /** @var \App\Models\Order $order */
    $order = $getRecord();
    $order->loadMissing(['user', 'items.product.brand', 'items.variantAttributes', 'governorate', 'payment']);

    $locale = app()->getLocale();
    $isAr = $locale === 'ar';
    $currency = __('EGP');
    $placeholder = "data:image/svg+xml;charset=UTF-8," . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" viewBox="0 0 80 80"><rect width="80" height="80" rx="12" fill="#f1f5f9"/><path d="M26 52l9-11 7 8 6-7 8 10H26z" fill="#cbd5e1"/><circle cx="31" cy="30" r="4" fill="#cbd5e1"/></svg>');

    $itemsSubtotal = 0.0;
    $totalQty = 0;

    foreach ($order->items as $item) {
        $qty = (int) ($item->pivot->quantity ?? 0);
        $price = (float) ($item->pivot->price ?? 0);
        $itemsSubtotal += $qty * $price;
        $totalQty += $qty;
    }

    $shippingCost = (float) ($order->shipping_amount ?? Setting::where('governorate_id', $order->governorate_id)->value('shipping') ?? 0);
    $discountAmount = (float) ($order->discount_amount ?? 0);
    $taxAmount = (float) ($order->tax_amount ?? 0);
    $canViewProducts = AdminAccess::can('view_products');
@endphp

<style>
    .ms-order-items-wrap {
        width: 100%;
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }

    .ms-order-items-table {
        width: 100%;
        border: 1px solid #e5e7eb;
        border-radius: 0.75rem;
        overflow: hidden;
        background: #ffffff;
    }

    html.dark .ms-order-items-table {
        border-color: #2e3038;
        background: #18191e;
    }

    .ms-order-items-head {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 130px 90px 140px;
        gap: 1rem;
        align-items: center;
        padding: 0.75rem 1rem;
        background: #f9fafb;
        border-bottom: 1px solid #e5e7eb;
        font-size: 0.78rem;
        font-weight: 700;
        color: #6b7280;
    }

    html.dark .ms-order-items-head {
        background: #14151a;
        border-bottom-color: #2e3038;
        color: #9ca3af;
    }

    .ms-order-item-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 130px 90px 140px;
        gap: 1rem;
        align-items: center;
        padding: 0.9rem 1rem;
        border-bottom: 1px solid #f3f4f6;
        transition: background-color 0.15s ease;
    }

    .ms-order-item-row:last-child {
        border-bottom: none;
    }

    .ms-order-item-row:hover {
        background: #fafafa;
    }

    html.dark .ms-order-item-row {
        border-bottom-color: #262830;
    }

    html.dark .ms-order-item-row:hover {
        background: #1f2027;
    }

    .ms-order-product-cell {
        display: flex;
        align-items: center;
        gap: 0.9rem;
        min-width: 0;
    }

    .ms-order-product-thumb {
        width: 68px;
        height: 68px;
        flex-shrink: 0;
        border-radius: 0.65rem;
        overflow: hidden;
        border: 1px solid #e5e7eb;
        background: #f3f4f6;
        display: block;
    }

    html.dark .ms-order-product-thumb {
        border-color: #2e3038;
        background: #121316;
    }

    .ms-order-product-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .ms-order-product-meta {
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
        min-width: 0;
    }

    .ms-order-product-title {
        font-size: 0.95rem;
        font-weight: 700;
        color: #111827;
        line-height: 1.4;
        text-decoration: none;
        word-break: break-word;
    }

    .ms-order-product-title:hover {
        color: #D9141E;
    }

    html.dark .ms-order-product-title {
        color: #f3f4f6;
    }

    html.dark .ms-order-product-title:hover {
        color: #f87171;
    }

    .ms-order-attrs {
        display: flex;
        flex-wrap: wrap;
        gap: 0.35rem;
        align-items: center;
    }

    .ms-order-attr-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        padding: 0.15rem 0.55rem;
        border-radius: 9999px;
        font-size: 0.72rem;
        font-weight: 600;
        background: #f3f4f6;
        color: #374151;
        border: 1px solid #e5e7eb;
    }

    html.dark .ms-order-attr-pill {
        background: #23252d;
        color: #d1d5db;
        border-color: #323540;
    }

    .ms-order-brand-pill {
        display: inline-flex;
        align-items: center;
        padding: 0.15rem 0.55rem;
        border-radius: 9999px;
        font-size: 0.72rem;
        font-weight: 700;
        background: rgba(217, 20, 30, 0.08);
        color: #D9141E;
    }

    html.dark .ms-order-brand-pill {
        background: rgba(217, 20, 30, 0.18);
        color: #fca5a5;
    }

    .ms-order-num-cell {
        font-size: 0.875rem;
        font-weight: 600;
        color: #374151;
        text-align: center;
        white-space: nowrap;
    }

    html.dark .ms-order-num-cell {
        color: #e5e7eb;
    }

    .ms-order-qty-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 2.25rem;
        padding: 0.2rem 0.65rem;
        border-radius: 0.5rem;
        font-size: 0.82rem;
        font-weight: 700;
        background: rgba(16, 185, 129, 0.1);
        color: #059669;
        border: 1px solid rgba(16, 185, 129, 0.22);
    }

    html.dark .ms-order-qty-badge {
        color: #34d399;
        background: rgba(16, 185, 129, 0.14);
        border-color: rgba(16, 185, 129, 0.3);
    }

    .ms-order-line-total {
        font-size: 0.92rem;
        font-weight: 800;
        color: #111827;
        text-align: end;
        white-space: nowrap;
    }

    html.dark .ms-order-line-total {
        color: #ffffff;
    }

    .ms-order-mobile-label {
        display: none;
        font-size: 0.72rem;
        color: #6b7280;
        margin-inline-end: 0.35rem;
    }

    .ms-order-footer-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem 1.5rem;
        padding: 0.85rem 1.1rem;
        border-radius: 0.75rem;
        background: #f9fafb;
        border: 1px solid #e5e7eb;
    }

    html.dark .ms-order-footer-bar {
        background: #14151a;
        border-color: #2e3038;
    }

    .ms-order-footer-stats {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.65rem 1.25rem;
        font-size: 0.82rem;
        color: #4b5563;
    }

    html.dark .ms-order-footer-stats {
        color: #9ca3af;
    }

    .ms-order-footer-total {
        display: flex;
        align-items: baseline;
        gap: 0.5rem;
        font-size: 1rem;
        font-weight: 800;
        color: #D9141E;
    }

    html.dark .ms-order-footer-total {
        color: #f87171;
    }

    @media (max-width: 768px) {
        .ms-order-items-head {
            display: none;
        }

        .ms-order-item-row {
            grid-template-columns: 1fr;
            gap: 0.65rem;
        }

        .ms-order-num-cell,
        .ms-order-line-total {
            text-align: start;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .ms-order-mobile-label {
            display: inline;
        }
    }
</style>

<div class="ms-order-items-wrap">
    @if ($order->items->isEmpty())
        <div style="padding:1.5rem;text-align:center;color:#6b7280;font-size:0.9rem;border:1px dashed #d1d5db;border-radius:0.75rem;">
            {{ __('No items found in this order.') }}
        </div>
    @else
        <div class="ms-order-items-table">
            <div class="ms-order-items-head">
                <div>{{ __('Product') }}</div>
                <div style="text-align:center;">{{ __('Unit Price') }}</div>
                <div style="text-align:center;">{{ __('Quantity') }}</div>
                <div style="text-align:end;">{{ __('Subtotal') }}</div>
            </div>

            @foreach ($order->items as $item)
                @php
                    $product = $item->product;
                    $productName = $product
                        ? ($isAr ? ($product->name_ar ?: $product->name_en) : ($product->name_en ?: $product->name_ar))
                        : __('Product') . " #{$item->product_id}";
                    $brandName = $product?->brand
                        ? ($isAr ? ($product->brand->name_ar ?: $product->brand->name_en) : ($product->brand->name_en ?: $product->brand->name_ar))
                        : null;
                    $rawImage = $item->main_image ?: (is_array($item->images) && ! empty($item->images) ? $item->images[0] : null);
                    $imageUrl = MediaField::resolveUrl($rawImage, 'products') ?? $placeholder;

                    $attrs = ProductHelper::getAttributesArray($item, $locale);
                    $qty = (int) ($item->pivot->quantity ?? 0);
                    $unitPrice = (float) ($item->pivot->price ?? 0);
                    $lineTotal = $qty * $unitPrice;
                    $productUrl = ($canViewProducts && $product)
                        ? ProductResource::getUrl('view', ['record' => $product->id])
                        : null;
                @endphp

                <div class="ms-order-item-row">
                    <div class="ms-order-product-cell">
                        @if ($productUrl)
                            <a href="{{ $productUrl }}" class="ms-order-product-thumb" title="{{ $productName }}">
                                <img src="{{ $imageUrl }}" alt="{{ $productName }}" onerror="this.onerror=null;this.src='{{ $placeholder }}';" />
                            </a>
                        @else
                            <div class="ms-order-product-thumb">
                                <img src="{{ $imageUrl }}" alt="{{ $productName }}" onerror="this.onerror=null;this.src='{{ $placeholder }}';" />
                            </div>
                        @endif

                        <div class="ms-order-product-meta">
                            @if ($productUrl)
                                <a href="{{ $productUrl }}" class="ms-order-product-title">
                                    {{ $productName }}
                                </a>
                            @else
                                <span class="ms-order-product-title">{{ $productName }}</span>
                            @endif

                            @if ($brandName || ! empty($attrs))
                                <div class="ms-order-attrs">
                                    @if ($brandName)
                                        <span class="ms-order-brand-pill">{{ $brandName }}</span>
                                    @endif

                                    @foreach ($attrs as $attrKey => $attrValue)
                                        <span class="ms-order-attr-pill">
                                            <span>{{ $attrKey }}:</span>
                                            <strong>{{ $attrValue }}</strong>
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="ms-order-num-cell">
                        <span class="ms-order-mobile-label">{{ __('Unit Price') }}:</span>
                        <span>{{ number_format($unitPrice, 2) }} {{ $currency }}</span>
                    </div>

                    <div class="ms-order-num-cell">
                        <span class="ms-order-mobile-label">{{ __('Quantity') }}:</span>
                        <span class="ms-order-qty-badge" dir="ltr">&times; {{ $qty }}</span>
                    </div>

                    <div class="ms-order-line-total">
                        <span class="ms-order-mobile-label">{{ __('Subtotal') }}:</span>
                        <span>{{ number_format($lineTotal, 2) }} {{ $currency }}</span>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="ms-order-footer-bar">
            <div class="ms-order-footer-stats">
                <span><strong>{{ __('Items') }}:</strong> {{ $order->items->count() }} ({{ $totalQty }} {{ __('Units') }})</span>
                <span><strong>{{ __('Subtotal') }}:</strong> {{ number_format((float) ($order->subtotal ?? $itemsSubtotal), 2) }} {{ $currency }}</span>
                <span><strong>{{ __('Shipping Cost') }}:</strong> {{ number_format($shippingCost, 2) }} {{ $currency }}</span>
                @if ($discountAmount > 0)
                    <span style="color:#10B981;font-weight:700;"><strong>{{ __('Discount') }}:</strong> -{{ number_format($discountAmount, 2) }} {{ $currency }}</span>
                @endif
                @if ($taxAmount > 0)
                    <span><strong>{{ __('Tax') }}:</strong> {{ number_format($taxAmount, 2) }} {{ $currency }}</span>
                @endif
            </div>

            <div class="ms-order-footer-total">
                <span>{{ __('Total Price') }}:</span>
                <span>{{ number_format((float) $order->total_price, 2) }} {{ $currency }}</span>
            </div>
        </div>
    @endif
</div>
