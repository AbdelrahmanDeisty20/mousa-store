<?php

namespace App\Service;

use App\Models\Cart;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CartIdentityResolver
{
    /**
     * Resolve either the authenticated Sanctum user or the caller's guest token.
     *
     * @return array{user: ?User, guest_token: ?string, is_explicit_guest_token: bool}
     */
    public function resolve(Request $request): array
    {
        $user = $request->user('sanctum') ?? auth('sanctum')->user();
        $explicitToken = $this->extractExplicitGuestToken($request);

        if ($user instanceof User) {
            return [
                'user' => $user,
                'guest_token' => $explicitToken,
                'is_explicit_guest_token' => $explicitToken !== null,
            ];
        }

        return [
            'user' => null,
            'guest_token' => $explicitToken ?? $this->fallbackGuestToken($request),
            'is_explicit_guest_token' => $explicitToken !== null,
        ];
    }

    /**
     * Extract an explicit guest identifier supplied via headers, request parameters, or cookies.
     */
    public function extractExplicitGuestToken(Request $request): ?string
    {
        $candidates = [
            $request->header('X-Guest-Token'),
            $request->header('X-Guest-Id'),
            $request->header('X-Device-Id'),
            $request->header('X-Session-Id'),
            $request->input('guest_token'),
            $request->input('guest_id'),
            $request->input('session_id'),
            $request->cookie('guest_token'),
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate)) {
                $trimmed = trim($candidate);
                if ($trimmed !== '' && strlen($trimmed) <= 120) {
                    return $trimmed;
                }
            }
        }

        return null;
    }

    /**
     * Deterministic fallback identifier so unauthenticated clients that omit custom headers
     * still keep a consistent cart and order trail across consecutive requests.
     */
    public function fallbackGuestToken(Request $request): string
    {
        $ip = (string) ($request->ip() ?? '127.0.0.1');
        $ua = substr((string) ($request->userAgent() ?? 'unknown'), 0, 200);

        return 'fb_' . hash('sha256', $ip . '|' . $ua);
    }

    /**
     * Find the active cart for the authenticated user (merging any explicit guest cart first) or guest.
     *
     * @param  array<int|string, mixed>  $with
     */
    public function findActiveCart(Request $request, array $with = []): ?Cart
    {
        $identity = $this->resolve($request);
        $user = $identity['user'];
        $guestToken = $identity['guest_token'];

        if ($user) {
            if ($guestToken) {
                $this->mergeGuestCartIntoUserCart($guestToken, $user);
            }

            $query = Cart::query();
            if ($with !== []) {
                $query->with($with);
            }

            return $query
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->first();
        }

        $query = Cart::query();
        if ($with !== []) {
            $query->with($with);
        }

        return $query
            ->whereNull('user_id')
            ->where('guest_token', $guestToken)
            ->where('status', 'active')
            ->first();
    }

    /**
     * Find or create an active cart for the authenticated user or guest visitor.
     */
    public function firstOrCreateActiveCart(Request $request): Cart
    {
        $identity = $this->resolve($request);
        $user = $identity['user'];
        $guestToken = $identity['guest_token'];

        if ($user) {
            if ($guestToken) {
                $this->mergeGuestCartIntoUserCart($guestToken, $user);
            }

            return Cart::firstOrCreate(
                ['user_id' => $user->id, 'status' => 'active'],
                ['total' => 0]
            );
        }

        return Cart::firstOrCreate(
            ['user_id' => null, 'guest_token' => $guestToken, 'status' => 'active'],
            ['total' => 0]
        );
    }

    /**
     * Merge any prior guest cart and guest orders (matched by explicit X-Device-Id / guest token,
     * or by OTP/social-verified email) into the authenticated user's account.
     */
    public function mergeGuestDataForUser(Request $request, User $user, bool $trustVerifiedEmail = false): int
    {
        $explicitToken = $this->extractExplicitGuestToken($request);

        if ($explicitToken !== null) {
            $this->mergeGuestCartIntoUserCart($explicitToken, $user);
        }

        $normalizedEmail = mb_strtolower(trim((string) $user->email));
        $canMatchEmail = $trustVerifiedEmail && $normalizedEmail !== '';

        if ($explicitToken === null && ! $canMatchEmail) {
            return 0;
        }

        return Order::whereNull('user_id')
            ->where(function ($query) use ($explicitToken, $canMatchEmail, $normalizedEmail): void {
                if ($explicitToken !== null) {
                    $query->where('guest_token', $explicitToken);
                }

                if ($canMatchEmail) {
                    $method = $explicitToken !== null ? 'orWhereRaw' : 'whereRaw';
                    $query->{$method}('LOWER(user_email) = ?', [$normalizedEmail]);
                }
            })
            ->update([
                'user_id' => $user->id,
                'guest_token' => null,
            ]);
    }

    private function mergeGuestCartIntoUserCart(string $guestToken, User $user): void
    {
        $guestCart = Cart::with('items')
            ->whereNull('user_id')
            ->where('guest_token', $guestToken)
            ->where('status', 'active')
            ->first();

        if (! $guestCart || $guestCart->items->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($guestCart, $user): void {
            $userCart = Cart::firstOrCreate(
                ['user_id' => $user->id, 'status' => 'active'],
                ['total' => 0]
            );

            foreach ($guestCart->items as $item) {
                $existing = $userCart->items()->where('property_id', $item->id)->first();
                $qty = (int) ($item->pivot->quantity ?? 1);
                $unitPrice = (float) ($item->pivot->unit_price ?? $item->price ?? 0);

                if ($existing) {
                    $newQty = (int) $existing->pivot->quantity + $qty;
                    $userCart->items()->updateExistingPivot($item->id, [
                        'quantity' => $newQty,
                        'unit_price' => $unitPrice,
                        'line_total' => $newQty * $unitPrice,
                    ]);
                } else {
                    $userCart->items()->attach($item->id, [
                        'quantity' => $qty,
                        'unit_price' => $unitPrice,
                        'line_total' => $qty * $unitPrice,
                    ]);
                }
            }

            $userCart->load('items');
            $userCart->total = $userCart->items->sum(fn ($i) => $i->pivot->line_total);
            $userCart->save();

            $guestCart->items()->detach();
            $guestCart->delete();
        });
    }
}
