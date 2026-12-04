<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\RelationManagers\ItemsRelationManager;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Livewire\Attributes\On;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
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
        $this->refreshFormData(['total']);
    }
}
