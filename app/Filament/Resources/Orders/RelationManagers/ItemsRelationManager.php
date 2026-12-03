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
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $relatedResource = OrderResource::class;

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
                        ->prefix('EGP '),
        ])
        ->headerActions([
            CreateAction::make(),
        ])
        ->actions([
            EditAction::make(),
            DeleteAction::make(),
        ])
        ->bulkActions([
            BulkActionGroup::make([
                DeleteBulkAction::make(),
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
                    ->afterStateUpdated(fn (Set $set, $state) =>
                        $set('unit_price', Product::find($state)?->price)),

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

    protected function afterSave(): void
    {
        $this->getRecord()->recalculateTotal();
    }
}
