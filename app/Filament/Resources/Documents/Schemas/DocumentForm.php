<?php

namespace App\Filament\Resources\Documents\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;

class DocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required()
                    ->maxLength(255),

                Repeater::make('lines')
                    ->relationship()
                    ->schema([
                        TextInput::make('label')
                            ->required()
                            ->columnSpan(2),

                        // The only thing that matters for the bug: a plain Filament
                        // ->mask() (Alpine's x-mask plugin, via the $money helper
                        // bundled in filament/forms' own JS) on a field inside the
                        // Repeater. No ->live(), no ->afterStateUpdated() needed —
                        // see README "Isolation" section.
                        TextInput::make('amount')
                            ->label('Betrag')
                            ->mask(RawJs::make("\$money(\$input, ',', '.', 2)"))
                            ->inputMode('decimal')
                            ->columnSpan(1),
                    ])
                    ->columns(3)
                    ->orderColumn('sort_order')
                    ->columnSpanFull(),
            ]);
    }
}
