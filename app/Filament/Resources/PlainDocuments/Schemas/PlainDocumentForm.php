<?php

namespace App\Filament\Resources\PlainDocuments\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PlainDocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required()
                    ->maxLength(255),

                // Control group for comparison against DocumentResource: identical
                // structure, but the "amount" field has NO ->mask(). See README
                // "Isolation" section — this one does not reproduce the bug.
                Repeater::make('lines')
                    ->relationship()
                    ->schema([
                        TextInput::make('label')
                            ->required()
                            ->columnSpan(2),

                        TextInput::make('amount')
                            ->label('Betrag')
                            ->numeric()
                            ->columnSpan(1),
                    ])
                    ->columns(3)
                    ->orderColumn('sort_order')
                    ->columnSpanFull(),
            ]);
    }
}
