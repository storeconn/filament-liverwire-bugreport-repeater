<?php

namespace App\Filament\Resources\PlainDocuments\Pages;

use App\Filament\Resources\PlainDocuments\PlainDocumentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlainDocuments extends ListRecords
{
    protected static string $resource = PlainDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
