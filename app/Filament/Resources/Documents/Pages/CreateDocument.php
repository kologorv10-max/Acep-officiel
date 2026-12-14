<?php

namespace App\Filament\Resources\Documents\Pages;

use App\Filament\Resources\Documents\DocumentResource;
use App\Models\Document;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateDocument extends CreateRecord
{
    use Translatable;

    protected static string $resource = DocumentResource::class;

    public function getTitle(): string
    {
        return 'Nouveau document';
    }

    protected function getHeaderActions(): array
    {
        return [LocaleSwitcher::make()];
    }

    /** Nouveau document : en fin de liste. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['ordre'] = (int) Document::max('ordre') + 1;

        return $data;
    }
}
