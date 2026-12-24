<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReviewResource\Pages;
use App\Filament\Support\AdminAccess;
use App\Models\Review;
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

class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedStar;

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return __('Sales & Customers');
    }

    public static function getNavigationLabel(): string | Htmlable
    {
        return __('Reviews');
    }

    public static function getModelLabel(): string
    {
        return __('Review');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Reviews');
    }

    public static function canViewAny(): bool
    {
        return AdminAccess::can('view_reviews');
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
        return parent::getEloquentQuery()->with([
            'user',
            'product' => fn ($query) => $query->withTrashed(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('user.email')
                    ->label(__('Customer'))
                    ->state(fn (Review $record): string => $record->user?->getFilamentName() ?? '—')
                    ->url(fn (Review $record): ?string => UserResource::editUrlFor($record->user))
                    ->searchable(['user.first_name', 'user.last_name', 'user.email']),

                TextColumn::make('product.name_ar')
                    ->label(__('Product'))
                    ->state(fn (Review $record): string => $record->product?->name ?: $record->product?->name_ar ?: $record->product?->name_en ?: '—')
                    ->url(fn (Review $record): ?string => ProductResource::viewUrlFor($record->product))
                    ->searchable(['product.name_ar', 'product.name_en']),

                TextColumn::make('rate')
                    ->label(__('Rating'))
                    ->badge()
                    ->color('warning')
                    ->sortable(),

                TextColumn::make('comment')
                    ->label(__('Comment'))
                    ->placeholder('—')
                    ->limit(60)
                    ->wrap(),

                TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime('Y-m-d')
                    ->sortable(),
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
            'index' => Pages\ListReviews::route('/'),
        ];
    }
}
