<?php

namespace App\Filament\Resources\Invoices\RelationManagers;

use App\Models\Invoice;
use App\Models\OrderItem;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Query\Builder;

/**
 * Lists the line items of the order an invoice was issued for.
 *
 * Always read-only: items belong to the order and are managed from the
 * Order resource, so the invoice amount never drifts from its items here.
 */
class OrderItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'orderItems';

    protected static ?string $title = 'Order Items';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('product.name')
            ->columns([
                TextColumn::make('product.name')
                    ->label('Product')
                    ->searchable(),
                TextColumn::make('product.sku')
                    ->label('SKU')
                    ->searchable(),
                TextColumn::make('quantity')
                    ->numeric(),
                TextColumn::make('unit_price')
                    ->prefix('EGP ')
                    ->numeric(decimalPlaces: 2),
                TextColumn::make('subtotal')
                    ->label('Subtotal')
                    ->state(fn (OrderItem $record): string => $record->subtotal())
                    ->prefix('EGP ')
                    ->numeric(decimalPlaces: 2)
                    ->summarize([
                        $this->vatSummarizer('subtotal', 'Subtotal (excl. VAT)'),
                        $this->vatSummarizer('vat', 'VAT ('.bcmul(Invoice::VAT_RATE, '100', 0).'%)'),
                        $this->vatSummarizer('total', 'Total (incl. VAT)'),
                    ]),
            ]);
    }

    /**
     * Summary row showing one part of the VAT breakdown of the items' gross total.
     *
     * @param  'subtotal'|'vat'|'total'  $part
     */
    private function vatSummarizer(string $part, string $label): Summarizer
    {
        return Summarizer::make()
            ->label($label)
            ->prefix('EGP ')
            ->numeric(decimalPlaces: 2)
            ->using(function (Builder $query) use ($part): string {
                $grossTotal = number_format((float) $query->sum($query->raw('quantity * unit_price')), 2, '.', '');

                return Invoice::splitVat($grossTotal)[$part];
            });
    }
}
