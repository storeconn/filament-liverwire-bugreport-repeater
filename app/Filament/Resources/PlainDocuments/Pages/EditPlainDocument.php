<?php

namespace App\Filament\Resources\PlainDocuments\Pages;

use App\Filament\Resources\PlainDocuments\PlainDocumentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPlainDocument extends EditRecord
{
    protected static string $resource = PlainDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
