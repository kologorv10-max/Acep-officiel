<?php

namespace App\Filament\Resources\Produits\Pages;

use App\Filament\Resources\Produits\ProduitResource;
use App\Models\Produit;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateProduit extends CreateRecord
{
    use Translatable;

    protected static string $resource = ProduitResource::class;

    public function getTitle(): string
    {
        return 'Nouvelle fiche produit';
    }

    protected function getHeaderActions(): array
    {
        return [LocaleSwitcher::make()];
    }

    /** Nouvelle fiche : en fin de liste (ordre des menus). */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['ordre'] = (int) Produit::max('ordre') + 1;

        return $data;
    }
}
