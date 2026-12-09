<?php

namespace App\Filament\Resources\Produits\Tables;

use App\Filament\ListeWordPress;
use App\Filament\Resources\Produits\ProduitResource;
use App\Models\Produit;
use Filament\Actions\BulkActionGroup;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Liste des produits et services à la façon de WordPress : photo, nom et état (liens au survol : éditeur, Réglages,
 * Voir, corbeille), rubrique, ligne du menu, auteur ; ordre par glisser-déposer (ordre des menus et des listes).
 */
class ProduitsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->extraAttributes(['class' => 'acep-liste-wp'])
            ->defaultSort('ordre')
            ->reorderable('ordre')
            ->paginated([25, 50])
            ->recordUrl(null)
            ->emptyStateHeading('Aucune fiche')
            ->emptyStateDescription('Créez une fiche avec « Ajouter ».')
            ->columns([
                ImageColumn::make('photo')->label('')->state(fn (Produit $record) => $record->adresseImage())
                    ->imageWidth(64)->imageHeight(48)->extraImgAttributes(['class' => 'rounded-lg object-cover', 'alt' => '']),
                ListeWordPress::titre('nom', 'Produit', ProduitResource::class,
                    fn (Produit $p) => (string) $p->nom,
                    fn (Produit $p) => match (true) {
                        ! $p->publie => 'Brouillon',
                        $p->brouillonEnAttente('fr') => 'Modifications non publiées',
                        default => null,
                    },
                    fn (Produit $p) => '/produits/'.$p->slug),
                TextColumn::make('rubrique')->label('Rubrique')->badge()->color('gray')
                    ->formatStateUsing(fn (string $state) => Produit::RUBRIQUES[$state][0] ?? $state),
                TextColumn::make('accroche_menu')->label('Dans le menu')->placeholder('—')->color('gray'),
                TextColumn::make('auteur.name')->label('Auteur')->placeholder('—')->color('gray'),
            ])
            ->filters([
                SelectFilter::make('rubrique')->label('Rubrique')->options(array_map(fn ($r) => $r[0], Produit::RUBRIQUES)),
            ])
            ->recordActions([ListeWordPress::actions(ProduitResource::class, 'la fiche')])
            ->toolbarActions([BulkActionGroup::make(ListeWordPress::actionsGroupees(Produit::class))]);
    }
}
