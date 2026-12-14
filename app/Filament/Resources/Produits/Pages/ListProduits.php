<?php

namespace App\Filament\Resources\Produits\Pages;

use App\Filament\ListeWordPress;
use App\Filament\Resources\Produits\ProduitResource;
use App\Models\Produit;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\ListRecords\Concerns\Translatable;

/** « Produits et services », comme WordPress : onglets Toutes / Crédit / Épargne / Services / Brouillons / Corbeille. */
class ListProduits extends ListRecords
{
    use Translatable;

    protected static string $resource = ProduitResource::class;

    public function getTabs(): array
    {
        return ListeWordPress::onglets(Produit::class, [
            'toutes' => ['Toutes', null],
            ...collect(Produit::RUBRIQUES)->mapWithKeys(fn ($r, $cle) => [$cle => [$r[0], fn (Builder $q) => $q->where('rubrique', $cle)]])->all(),
            'brouillons' => ['Brouillons', fn (Builder $q) => $q->where('publie', false)],
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [LocaleSwitcher::make(), CreateAction::make()->label('Ajouter')->icon(Heroicon::OutlinedPlus)];
    }
}
