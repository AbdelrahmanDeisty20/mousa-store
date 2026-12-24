<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AddressResource\Pages;
use App\Filament\Support\AdminAccess;
use App\Models\Address;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class AddressResource extends Resource
{
    protected static ?string $model = Address::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('Sales & Customers');
    }

    public static function getNavigationLabel(): string | Htmlable
    {
        return __('Addresses');
    }

    public static function getModelLabel(): string
    {
        return __('Address');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Addresses');
    }

    public static function canViewAny(): bool
    {
        return AdminAccess::can('view_addresses');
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
        return parent::getEloquentQuery()->with(['user']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('user.email')
                    ->label(__('Customer'))
                    ->state(fn (Address $record): string => $record->user?->getFilamentName() ?? '—')
                    ->url(fn (Address $record): ?string => UserResource::editUrlFor($record->user))
                    ->searchable(['user.first_name', 'user.last_name', 'user.email']),

                TextColumn::make('name_address')
                    ->label(__('Label'))
                    ->placeholder('—')
                    ->searchable(),

                TextColumn::make('city')
                    ->label(__('City'))
                    ->placeholder('—')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('phone')
                    ->label(__('Phone'))
                    ->placeholder('—')
                    ->searchable(),

                TextColumn::make('address')
                    ->label(__('Address'))
                    ->placeholder('—')
                    ->limit(50),
            ])
            ->recordActions([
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
            'index' => Pages\ListAddresses::route('/'),
        ];
    }
}
