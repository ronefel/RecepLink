<?php

namespace App\Filament\Resources\Guiches\Pages;

use App\Filament\Resources\Guiches\GuicheResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditGuiche extends EditRecord
{
    protected static string $resource = GuicheResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
