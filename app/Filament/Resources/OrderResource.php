<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Filament\Support\AdminAccess;
use App\Models\Notification as UserNotification;
use App\Models\Order;
use App\Models\Property;
use App\Models\Setting;
use App\Mail\OrderStatusMail;
use App\Service\FirebaseNotificationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('Sales & Customers');
    }

    public static function getNavigationLabel(): string | Htmlable
    {
        return __('Orders');
    }

    public static function getModelLabel(): string
    {
        return __('Order');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Orders');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Order::where('status', 'pending')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string | array | null
    {
        return 'warning';
    }

    public static function canViewAny(): bool
    {
        return AdminAccess::can('view_orders');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return AdminAccess::can('delete_orders', false);
    }

    public static function canDeleteAny(): bool
    {
        return AdminAccess::can('delete_orders', false);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'user',
            'governorate',
            'payment',
            'items.product.brand',
            'items.variantAttributes',
        ]);
    }

    public static function viewUrlFor(?Order $order): ?string
    {
        if (! $order || ! AdminAccess::can('view_orders')) {
            return null;
        }

        return self::getUrl('view', ['record' => $order->id]);
    }

    public static function makeProcessAction(): Action
    {
        return Action::make('process')
            ->label(__('Process Order'))
            ->icon(Heroicon::OutlinedTruck)
            ->color('info')
            ->requiresConfirmation()
            ->visible(fn (Order $record): bool => in_array($record->status, ['pending', 'paid'], true) && AdminAccess::can('edit_orders'))
            ->action(function (Order $record): void {
                $record->update(['status' => 'processing']);

                self::notifyStatusUpdate(
                    $record,
                    'processing',
                    'تحديث حالة الطلب',
                    "تم شحن الطلب رقم {$record->order_number} وسيصل إليك قريبًا"
                );

                FilamentNotification::make()
                    ->title(__('Order moved to processing'))
                    ->success()
                    ->send();
            });
    }

    public static function makeCompleteAction(): Action
    {
        return Action::make('complete')
            ->label(__('Complete Order'))
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->requiresConfirmation()
            ->visible(fn (Order $record): bool => in_array($record->status, ['pending', 'processing', 'paid'], true) && AdminAccess::can('edit_orders'))
            ->action(function (Order $record): void {
                $record->update(['status' => 'completed']);

                self::notifyStatusUpdate(
                    $record,
                    'completed',
                    'تحديث حالة الطلب',
                    "تم تأكيد واكتمال الطلب رقم {$record->order_number} بنجاح"
                );

                FilamentNotification::make()
                    ->title(__('Order marked as completed'))
                    ->success()
                    ->send();
            });
    }

    public static function makeCancelAction(): Action
    {
        return Action::make('cancel')
            ->label(__('Cancel Order'))
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->schema([
                Textarea::make('notice')
                    ->label(__('Cancellation Reason / Notice'))
                    ->rows(3),
            ])
            ->visible(fn (Order $record): bool => ! in_array($record->status, ['cancelled', 'completed'], true) && AdminAccess::can('edit_orders'))
            ->action(function (Order $record, array $data): void {
                if ($record->status === 'cancelled') {
                    return;
                }

                DB::transaction(function () use ($record, $data): void {
                    $record->update([
                        'status' => 'cancelled',
                        'notice' => $data['notice'] ?? null,
                    ]);

                    foreach ($record->items as $item) {
                        $item->stock += (int) ($item->pivot->quantity ?? 0);
                        $item->save();

                        if (method_exists($item, 'trashed') && $item->trashed()) {
                            $item->restore();
                        }
                    }
                });

                $noticeSuffix = filled($data['notice'] ?? null) ? " ({$data['notice']})" : '';
                self::notifyStatusUpdate(
                    $record,
                    'cancelled',
                    'تحديث حالة الطلب',
                    "تم إلغاء الطلب رقم {$record->order_number}{$noticeSuffix}"
                );

                FilamentNotification::make()
                    ->title(__('Order cancelled successfully'))
                    ->warning()
                    ->send();
            });
    }

    private static function notifyStatusUpdate(Order $record, string $status, string $title, string $body): void
    {
        if ($record->user_id) {
            self::notifyCustomer((int) $record->user_id, $record->id, $status, $title, $body);
        }

        OrderStatusMail::dispatchForOrder($record, $status, $record->notice);
    }

    private static function notifyCustomer(int $userId, int $orderId, string $status, string $title, string $body): void
    {
        UserNotification::create([
            'user_id' => $userId,
            'title' => $title,
            'body' => $body,
            'type' => 'order_status',
            'data' => ['order_id' => $orderId, 'status' => $status],
            'is_read' => false,
        ]);

        $order = Order::with('user.fcmTokens')->find($orderId);
        $tokens = $order?->user?->fcmTokens?->pluck('fcm_token') ?? collect();

        if ($tokens->isEmpty()) {
            return;
        }

        $service = app(FirebaseNotificationService::class);
        foreach ($tokens as $token) {
            try {
                $service->sendToToken($token, $title, $body, [
                    'type' => 'order_status',
                    'order_id' => $orderId,
                    'status' => $status,
                ]);
            } catch (\Throwable) {
                // Keep workflow resilient if an FCM token is expired
            }
        }
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(12)
            ->components([
                Section::make(__('Order Summary'))
                    ->icon(Heroicon::OutlinedClipboardDocumentList)
                    ->columnSpan(['default' => 12, 'lg' => 7])
                    ->columns(['default' => 1, 'sm' => 2, 'xl' => 3])
                    ->schema([
                        TextEntry::make('order_number')
                            ->label(__('Order Number'))
                            ->weight('bold')
                            ->copyable()
                            ->extraAttributes(['dir' => 'ltr', 'style' => 'width:fit-content'])
                            ->columnSpan(['default' => 1, 'sm' => 2]),

                        TextEntry::make('status')
                            ->label(__('Status'))
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => __(ucfirst($state)))
                            ->color(fn (string $state): string => match ($state) {
                                'pending' => 'warning',
                                'processing' => 'info',
                                'paid', 'completed' => 'success',
                                'cancelled' => 'danger',
                                default => 'gray',
                            }),

                        TextEntry::make('created_at')
                            ->label(__('Created At'))
                            ->dateTime('Y-m-d h:i A')
                            ->extraAttributes(['dir' => 'ltr', 'style' => 'width:fit-content']),

                        TextEntry::make('payment_summary')
                            ->label(__('Payment Method'))
                            ->state(function (Order $record): string {
                                if (! $record->payment) {
                                    return '—';
                                }

                                $method = __(ucwords(str_replace('_', ' ', (string) $record->payment->method)));
                                $status = __(ucfirst((string) $record->payment->status));

                                return "{$method} ({$status})";
                            })
                            ->badge()
                            ->color(fn (Order $record): string => match ($record->payment?->status) {
                                'completed', 'paid' => 'success',
                                'failed' => 'danger',
                                default => 'gray',
                            }),

                        TextEntry::make('payment_reference')
                            ->label(__('Reference Code'))
                            ->copyable()
                            ->extraAttributes(['dir' => 'ltr', 'style' => 'width:fit-content'])
                            ->state(function (Order $record): ?string {
                                $payment = $record->payment;
                                if (! $payment) {
                                    return null;
                                }

                                if (filled($payment->transaction_id)) {
                                    return (string) $payment->transaction_id;
                                }

                                $payload = is_array($payment->response)
                                    ? $payment->response
                                    : (is_string($payment->response) ? json_decode($payment->response, true) : null);

                                return is_array($payload)
                                    ? ($payload['reference_code'] ?? $payload['reference'] ?? $payload['invoice_id'] ?? null)
                                    : null;
                            })
                            ->visible(function (Order $record): bool {
                                $payment = $record->payment;
                                if (! $payment) {
                                    return false;
                                }

                                if (filled($payment->transaction_id)) {
                                    return true;
                                }

                                $payload = is_array($payment->response)
                                    ? $payment->response
                                    : (is_string($payment->response) ? json_decode($payment->response, true) : null);

                                return is_array($payload) && filled($payload['reference_code'] ?? $payload['reference'] ?? $payload['invoice_id'] ?? null);
                            }),

                        TextEntry::make('coupon_code')
                            ->label(__('Promo Code'))
                            ->badge()
                            ->color('success')
                            ->visible(fn (Order $record): bool => filled($record->coupon_code)),

                        TextEntry::make('subtotal_display')
                            ->label(__('Subtotal'))
                            ->state(function (Order $record): string {
                                $subtotal = $record->subtotal ?? $record->items->sum(
                                    fn (Property $item): float => (float) ($item->pivot->quantity ?? 0) * (float) ($item->pivot->price ?? 0)
                                );

                                return number_format((float) $subtotal, 2) . ' ' . __('EGP');
                            }),

                        TextEntry::make('discount_display')
                            ->label(__('Discount'))
                            ->color('success')
                            ->state(fn (Order $record): string => '-' . number_format((float) ($record->discount_amount ?? 0), 2) . ' ' . __('EGP'))
                            ->visible(fn (Order $record): bool => (float) ($record->discount_amount ?? 0) > 0),

                        TextEntry::make('tax_display')
                            ->label(__('Tax'))
                            ->state(fn (Order $record): string => number_format((float) ($record->tax_amount ?? 0), 2) . ' ' . __('EGP'))
                            ->visible(fn (Order $record): bool => (float) ($record->tax_amount ?? 0) > 0),

                        TextEntry::make('shipping_cost')
                            ->label(__('Shipping Cost'))
                            ->state(function (Order $record): string {
                                $cost = $record->shipping_amount ?? Setting::where('governorate_id', $record->governorate_id)->value('shipping') ?? 0;

                                return number_format((float) $cost, 2) . ' ' . __('EGP');
                            }),

                        TextEntry::make('total_display')
                            ->label(__('Total Price'))
                            ->weight('bold')
                            ->color('primary')
                            ->state(fn (Order $record): string => number_format((float) $record->total_price, 2) . ' ' . __('EGP')),

                        TextEntry::make('notice')
                            ->label(__('Notice'))
                            ->color('danger')
                            ->visible(fn (Order $record): bool => filled($record->notice))
                            ->columnSpanFull(),
                    ]),

                Section::make(__('Customer & Delivery'))
                    ->icon(Heroicon::OutlinedUserCircle)
                    ->columnSpan(['default' => 12, 'lg' => 5])
                    ->columns(2)
                    ->schema([
                        TextEntry::make('user_name')
                            ->label(__('Customer Name'))
                            ->weight('bold')
                            ->url(fn (Order $record): ?string => UserResource::editUrlFor($record->user)),

                        TextEntry::make('account_type')
                            ->label(__('Account Type'))
                            ->badge()
                            ->state(fn (Order $record): string => $record->user_id ? __('Registered Customer') : __('Guest'))
                            ->color(fn (Order $record): string => $record->user_id ? 'success' : 'gray'),

                        TextEntry::make('user_phone')
                            ->label(__('Phone'))
                            ->placeholder('—')
                            ->copyable()
                            ->extraAttributes(['dir' => 'ltr', 'style' => 'width:fit-content']),

                        TextEntry::make('governorate.name')
                            ->label(__('Governorate'))
                            ->placeholder('—')
                            ->badge()
                            ->color('gray'),

                        TextEntry::make('user_email')
                            ->label(__('Email'))
                            ->copyable()
                            ->extraAttributes(['dir' => 'ltr', 'style' => 'width:fit-content'])
                            ->columnSpanFull()
                            ->state(fn (Order $record): ?string => $record->user_email ?: $record->user?->email)
                            ->visible(fn (Order $record): bool => filled($record->user_email ?: $record->user?->email)),

                        TextEntry::make('user_address')
                            ->label(__('Address'))
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),

                Section::make(__('Order Items'))
                    ->icon(Heroicon::OutlinedShoppingBag)
                    ->columnSpanFull()
                    ->schema([
                        ViewEntry::make('order_items_list')
                            ->hiddenLabel()
                            ->view('filament.infolists.order-items')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('order_number')
                    ->label(__('Order Number'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('user_name')
                    ->label(__('Customer'))
                    ->description(fn (Order $record): string => $record->user_id ? __('Registered Customer') : __('Guest'))
                    ->searchable(['user_name', 'user_phone', 'user_email']),

                TextColumn::make('user_phone')
                    ->label(__('Phone'))
                    ->placeholder('—')
                    ->searchable(),

                TextColumn::make('governorate.name')
                    ->label(__('Governorate'))
                    ->placeholder('—'),

                TextColumn::make('payment.method')
                    ->label(__('Payment Method'))
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (?string $state): string => $state ? __(ucwords(str_replace('_', ' ', $state))) : '—')
                    ->placeholder('—'),

                TextColumn::make('total_price')
                    ->label(__('Total Price'))
                    ->money('EGP')
                    ->sortable(),

                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'processing' => 'info',
                        'paid', 'completed' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => __(ucfirst($state)))
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options([
                        'pending' => __('Pending'),
                        'processing' => __('Processing'),
                        'paid' => __('Paid'),
                        'completed' => __('Completed'),
                        'cancelled' => __('Cancelled'),
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                self::makeProcessAction(),
                self::makeCompleteAction(),
                self::makeCancelAction(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'view' => Pages\ViewOrder::route('/{record}'),
        ];
    }
}
