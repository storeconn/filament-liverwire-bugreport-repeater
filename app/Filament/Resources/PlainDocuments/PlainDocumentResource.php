<?php

namespace App\Filament\Resources\PlainDocuments;

use App\Filament\Resources\PlainDocuments\Pages\CreatePlainDocument;
use App\Filament\Resources\PlainDocuments\Pages\EditPlainDocument;
use App\Filament\Resources\PlainDocuments\Pages\ListPlainDocuments;
use App\Filament\Resources\PlainDocuments\Schemas\PlainDocumentForm;
use App\Filament\Resources\PlainDocuments\Tables\PlainDocumentsTable;
use App\Models\PlainDocument;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PlainDocumentResource extends Resource
{
    protected static ?string $model = PlainDocument::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return PlainDocumentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PlainDocumentsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlainDocuments::route('/'),
            'create' => CreatePlainDocument::route('/create'),
            'edit' => EditPlainDocument::route('/{record}/edit'),
        ];
    }
}
