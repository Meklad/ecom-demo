<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\OrderItem;
use App\Models\Product;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Query\Builder;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $relatedResource = OrderResource::class;

    /**
     * Livewire event dispatched after items change, listened to by the order pages.
     */
    public const string ORDER_TOTAL_CHANGED_EVENT = 'order-total-changed';

    /**
     * Items cannot be added, edited or removed once the order is
     * shipped or cancelled.
     */
    public function isReadOnly(): bool
    {
        return $this->getOwnerRecord()->isLocked() || parent::isReadOnly();
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product.name')->label('Product'),
                TextColumn::make('order.customer.name')->label('Customer'),
                TextColumn::make('quantity'),
                TextColumn::make('unit_price')->prefix('EGP ')->numeric(decimalPlaces: 2),
                TextColumn::make('subtotal')
                    ->label('Subtotal')
                    ->state(fn (OrderItem $record): string => $record->subtotal())
                    ->numeric(decimalPlaces: 2)
                    ->prefix('EGP ')
                    ->summarize(
                        Summarizer::make()
                            ->label('Order Total')
                            ->prefix('EGP ')
                            ->numeric(decimalPlaces: 2)
                            ->using(fn (Builder $query): float => (float) $query->sum($query->raw('quantity * unit_price'))),
                    ),
            ])
            ->headerActions([
                CreateAction::make()
                    ->after(fn () => $this->notifyOrderTotalChanged()),
            ])
            ->actions([
                EditAction::make()
                    ->after(fn () => $this->notifyOrderTotalChanged()),
                DeleteAction::make()
                    ->after(fn () => $this->notifyOrderTotalChanged()),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->after(fn () => $this->notifyOrderTotalChanged()),
                ]),
            ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('product_id')
                    ->relationship('product', 'name')
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Set $set, $state) => $set('unit_price', Product::find($state)?->price)),

                TextInput::make('unit_price')
                    ->numeric()
                    ->prefix('EGP')
                    ->required(),

                TextInput::make('quantity')
                    ->numeric()
                    ->minValue(1)
                    ->required(),
            ]);
    }

    /**
     * Tell the owner page that the order total was recalculated so it can
     * refresh without a full page reload. The recalculation itself happens
     * in the OrderItem model events.
     */
    private function notifyOrderTotalChanged(): void
    {
        $this->dispatch(self::ORDER_TOTAL_CHANGED_EVENT);
    }
}
