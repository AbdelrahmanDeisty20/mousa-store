<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentResource\Pages;
use App\Filament\Support\AdminAccess;
use App\Models\Payment;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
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
use UnitEnum;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('Sales & Customers');
    }

    public static function getNavigationLabel(): string | Htmlable
    {
        return __('Payments');
    }

    public static function getModelLabel(): string
    {
        return __('Payment');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Payments');
    }

    public static function canViewAny(): bool
    {
        return AdminAccess::can('view_payments');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['order']);
    }

    public static function formatMethod(?string $method): string
    {
        return filled($method)
            ? __(ucwords(str_replace('_', ' ', $method)))
            : '—';
    }

    public static function extractReference(Payment $record): ?string
    {
        if (filled($record->transaction_id)) {
            return (string) $record->transaction_id;
        }

        $payload = is_array($record->response)
            ? $record->response
            : (is_string($record->response) ? json_decode($record->response, true) : null);

        if (! is_array($payload)) {
            return null;
        }

        $ref = $payload['reference_code'] ?? $payload['reference'] ?? $payload['invoice_id'] ?? $payload['transaction_id'] ?? null;

        return filled($ref) ? (string) $ref : null;
    }

    public static function formatResponse(Payment $record): ?string
    {
        if (blank($record->response)) {
            return null;
        }

        if (is_array($record->response)) {
            return json_encode($record->response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }

        $decoded = json_decode((string) $record->response, true);

        return is_array($decoded)
            ? json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
            : (string) $record->response;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Payment Details'))
                ->columns(2)
                ->schema([
                    TextEntry::make('order.order_number')
                        ->label(__('Order Number'))
                        ->placeholder('—')
                        ->weight('bold')
                        ->url(fn (Payment $record): ?string => OrderResource::viewUrlFor($record->order)),

                    TextEntry::make('method')
                        ->label(__('Payment Method'))
                        ->badge()
                        ->color('info')
                        ->formatStateUsing(fn (?string $state): string => self::formatMethod($state)),

                    TextEntry::make('amount')
                        ->label(__('Amount'))
                        ->money('EGP'),

                    TextEntry::make('status')
                        ->label(__('Status'))
                        ->badge()
                        ->formatStateUsing(fn (?string $state): string => $state ? __(ucfirst($state)) : '—')
                        ->color(fn (?string $state): string => match ($state) {
                            'completed', 'paid' => 'success',
                            'failed' => 'danger',
                            default => 'warning',
                        }),

                    TextEntry::make('transaction_id')
                        ->label(__('Transaction ID'))
                        ->state(fn (Payment $record): ?string => self::extractReference($record))
                        ->placeholder('—')
                        ->copyable()
                        ->extraAttributes(['dir' => 'ltr', 'style' => 'width:fit-content']),

                    TextEntry::make('created_at')
                        ->label(__('Created At'))
                        ->dateTime('Y-m-d H:i'),

                    TextEntry::make('response')
                        ->label(__('Payment Gateway Response'))
                        ->state(fn (Payment $record): ?string => self::formatResponse($record))
                        ->placeholder('—')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('order.order_number')
                    ->label(__('Order Number'))
                    ->placeholder('—')
                    ->weight('bold')
                    ->url(fn (Payment $record): ?string => OrderResource::viewUrlFor($record->order))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('method')
                    ->label(__('Payment Method'))
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (?string $state): string => self::formatMethod($state)),

                TextColumn::make('amount')
                    ->label(__('Amount'))
                    ->money('EGP')
                    ->sortable(),

                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state ? __(ucfirst($state)) : '—')
                    ->color(fn (?string $state): string => match ($state) {
                        'completed', 'paid' => 'success',
                        'failed' => 'danger',
                        default => 'warning',
                    })
                    ->sortable(),

                TextColumn::make('transaction_id')
                    ->label(__('Transaction ID'))
                    ->state(fn (Payment $record): ?string => self::extractReference($record))
                    ->placeholder('—')
                    ->copyable()
                    ->searchable(),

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
                        'completed' => __('Completed'),
                        'failed' => __('Failed'),
                    ]),
                SelectFilter::make('method')
                    ->label(__('Payment Method'))
                    ->options([
                        'cash' => __('Cash'),
                        'credit_card' => __('Credit Card'),
                        'vodafone_cash' => __('Vodafone Cash'),
                        'fawry' => __('Fawry'),
                        'valu' => __('Valu'),
                        'sympl' => __('Sympl'),
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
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
            'index' => Pages\ListPayments::route('/'),
        ];
    }
}
