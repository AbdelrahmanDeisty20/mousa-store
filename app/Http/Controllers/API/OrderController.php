<?php

namespace App\Http\Controllers\API;

use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\OrderRequest;
use App\Models\{Order, Setting};
use App\Service\CartIdentityResolver;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    private function applyGuestContactFilter($query, string $contact): void
    {
        $normalizedEmail = mb_strtolower($contact);
        $localPhone = (string) preg_replace('/^\+?20/', '0', $contact);
        $intlPhone = str_starts_with($localPhone, '0') ? '+2' . $localPhone : $contact;
        $phoneVariants = array_values(array_unique(array_filter([$contact, $localPhone, $intlPhone])));

        $query->where(function ($q) use ($phoneVariants, $normalizedEmail): void {
            $q->whereIn('user_phone', $phoneVariants)
                ->orWhereRaw('LOWER(user_email) = ?', [$normalizedEmail]);
        });
    }

    public function index(Request $request, CartIdentityResolver $identityResolver)
    {
        $identity = $identityResolver->resolve($request);
        $user = $identity['user'];
        $guestToken = $identity['guest_token'];

        if ($user && $user->is_verfived) {
            $identityResolver->mergeGuestDataForUser($request, $user, trustVerifiedEmail: true);
        }

        $query = Order::with([
            'items' => function ($query) {
                $query
                    ->join('products', 'products.id', '=', 'properties.product_id')
                    ->select(
                        'properties.*',
                        'products.name_ar',
                        'products.name_en'
                    );
            },
        ])->select(['id', 'order_number', 'created_at', 'status']);

        if ($user) {
            $query->where('user_id', $user->id);
        } else {
            $orderNumber = trim((string) $request->input('order_number', ''));
            $contact = trim((string) ($request->input('phone') ?? $request->input('user_phone') ?? $request->input('email') ?? ''));

            if ($orderNumber !== '' && $contact !== '') {
                $query->where('order_number', $orderNumber);
                $this->applyGuestContactFilter($query, $contact);
            } else {
                $query->whereNull('user_id')->where('guest_token', $guestToken);
            }
        }

        $orders = $query->latest('id')->get();

        $data = $orders->map(function ($order) {
            return [
                'id'           => $order->id,
                'order_number' => $order->order_number,
                'created_at'   => $order->created_at,
                'status'       => $order->status,
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    public function show(OrderRequest $request, CartIdentityResolver $identityResolver)
    {
        $identity = $identityResolver->resolve($request);
        $user = $identity['user'];
        $guestToken = $identity['guest_token'];
        $data = $request->validated();

        $orderQuery = Order::with([
            'items' => function ($query) {
                $query
                    ->with('variantAttributes') // 👈 نفس نظام show المنتج
                    ->join('products', 'products.id', '=', 'properties.product_id')
                    ->select(
                        'properties.*',
                        'products.name_ar',
                        'products.name_en'
                    );
            },
        ])->select([
            'id',
            'order_number',
            'user_id',
            'guest_token',
            'user_name',
            'user_phone',
            'user_email',
            'user_address',
            'governorate_id',
            'subtotal',
            'discount_amount',
            'tax_amount',
            'shipping_amount',
            'total_price',
            'status',
            'created_at',
        ]);

        if ($user) {
            $orderQuery->where('user_id', $user->id);
        } else {
            $orderNumber = trim((string) ($data['order_number'] ?? ''));
            $contact = trim((string) ($data['phone'] ?? $data['user_phone'] ?? $data['email'] ?? ''));

            if ($orderNumber !== '' && $contact !== '') {
                $orderQuery->where('order_number', $orderNumber);
                $this->applyGuestContactFilter($orderQuery, $contact);
            } else {
                $orderQuery->whereNull('user_id')->where('guest_token', $guestToken);
            }
        }

        $order = ! empty($data['order_id'])
            ? $orderQuery->find($data['order_id'])
            : $orderQuery->where('order_number', $data['order_number'])->first();

        if (! $order) {
            return response()->json([
                'success' => true,
                'message' => 'there is no order with this id',
            ], 200);
        }

        $items = $order->items->map(function ($item) {
            // ✅ attributes زي show المنتج
            $attributes = $item->variantAttributes
                ->mapWithKeys(fn ($attr) => [
                    app()->getLocale() === 'ar'
                        ? $attr->key_ar
                        : $attr->key_en
                    =>
                    app()->getLocale() === 'ar'
                        ? $attr->value_ar
                        : $attr->value_en,
                ]);

            return [
                'product_name' => app()->getLocale() === 'ar'
                    ? $item->name_ar
                    : $item->name_en,

                'quantity'   => $item->pivot->quantity,
                'price'      => $item->pivot->price,
                'total'      => $item->pivot->quantity * $item->pivot->price,
                'image'      => $item->image_path, // من properties
                'attributes' => $attributes,        // 👈 المطلوب
            ];
        });

        $shipping = $order->shipping_amount ?? Setting::where('governorate_id', $order->governorate_id)
            ->value('shipping');

        return response()->json([
            'success' => true,
            'data' => [
                'order' => [
                    'id'              => $order->id,
                    'order_number'    => $order->order_number,
                    'user_name'       => $order->user_name,
                    'user_phone'      => $order->user_phone,
                    'user_address'    => $order->user_address,
                    'status'          => $order->status,
                    'subtotal'        => $order->subtotal,
                    'discount_amount' => $order->discount_amount,
                    'tax_amount'      => $order->tax_amount,
                    'total_price'     => $order->total_price,
                    'shipping'        => $shipping,
                    'created_at'      => $order->created_at,
                ],
                'product' => $items,
            ],
        ], 200);
    }
}
