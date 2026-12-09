<?php

namespace App\Filament\Resources\Produits\Pages;

use App\Filament\Resources\Produits\ProduitResource;
use App\Models\Produit;
use App\Support\ContenusEditeur;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

/**
 * Nouvelle fiche : en-tête et contenu de départ remplis ici (brouillon), puis l'éditeur s'ouvre sur le corps de la fiche,
 * construit d'après ces champs (modèle commun), à compléter et à publier.
 */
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

    /** Nouvelle fiche : en fin de liste (ordre des menus), en brouillon. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [...$data, 'ordre' => (int) Produit::withTrashed()->max('ordre') + 1, 'user_id' => auth()->id(), 'publie' => false];
    }

    protected function afterCreate(): void
    {
        ContenusEditeur::convertirProduit($this->getRecord());
    }

    protected function getRedirectUrl(): string
    {
        return ProduitResource::getUrl('editeur', ['record' => $this->getRecord()]);
    }
}
