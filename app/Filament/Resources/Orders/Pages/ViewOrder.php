<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\RelationManagers\ItemsRelationManager;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Livewire\Attributes\On;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }

    /**
     * Show the recalculated total as soon as the order items change,
     * without reloading the page.
     */
    #[On(ItemsRelationManager::ORDER_TOTAL_CHANGED_EVENT)]
    public function refreshOrderTotal(): void
    {
        $this->record->refresh();
    }
}
