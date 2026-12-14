<?php

namespace App\Filament\Resources\Produits;

use App\Filament\Concerns\LibellesFrancais;
use App\Filament\Resources\Produits\Pages\CreateProduit;
use App\Filament\Resources\Produits\Pages\EditProduit;
use App\Filament\Resources\Produits\Pages\EditeurProduit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\Produits\Pages\ListProduits;
use App\Filament\Resources\Produits\Schemas\ProduitForm;
use App\Filament\Resources\Produits\Tables\ProduitsTable;
use App\Models\Produit;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

/** Produits et services : fiches /produits/{slug} et sous-menus Crédit, Épargne, Services de l'en-tête. */
class ProduitResource extends Resource
{
    use LibellesFrancais, Translatable;

    protected static ?string $model = Produit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'fiche produit';

    protected static ?string $pluralModelLabel = 'produits et services';

    protected static ?string $navigationLabel = 'Produits et services';

    protected static ?string $slug = 'produits';

    protected static ?string $recordTitleAttribute = 'nom';

    /** Recherche globale du back office (en haut de l'écran) : champs cherchés, sans distinction de majuscules ni d'accents. */
    public static function getGloballySearchableAttributes(): array
    {
        return ['nom', 'nom_menu', 'slug'];
    }

    public static function getGlobalSearchResultDetails(\Illuminate\Database\Eloquent\Model $record): array
    {
        return ['Rubrique' => \App\Models\Produit::RUBRIQUES[$record->rubrique][0] ?? $record->rubrique, 'État' => $record->publie ? 'Publiée' : 'Brouillon'];
    }

    /** Les éléments à la corbeille ne sortent pas dans la recherche globale. */
    public static function getGlobalSearchEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getGlobalSearchEloquentQuery()->withoutTrashed();
    }

    public static function form(Schema $schema): Schema
    {
        return ProduitForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProduitsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProduits::route('/'),
            'create' => CreateProduit::route('/create'),
            'edit' => EditProduit::route('/{record}/edit'),
            'editeur' => EditeurProduit::route('/{record}/editeur'),
        ];
    }

    /** Corbeille comprise : les onglets de la liste choisissent. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
