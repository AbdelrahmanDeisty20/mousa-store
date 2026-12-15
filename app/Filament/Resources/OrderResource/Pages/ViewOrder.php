<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string
    {
        return __('Order') . ' #' . $this->record->order_number;
    }

    protected function getHeaderActions(): array
    {
        return [
            OrderResource::makeProcessAction(),
            OrderResource::makeCompleteAction(),
            OrderResource::makeCancelAction(),
            DeleteAction::make(),
        ];
    }
}
