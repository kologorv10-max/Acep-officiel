<?php

namespace App\Filament\Resources\ConditionsTarifaires;

use App\Filament\Concerns\LibellesFrancais;
use App\Filament\Resources\ConditionsTarifaires\Pages\CreateConditionTarifaire;
use App\Filament\Resources\ConditionsTarifaires\Pages\EditConditionTarifaire;
use App\Filament\Resources\ConditionsTarifaires\Pages\ListConditionsTarifaires;
use App\Filament\Resources\ConditionsTarifaires\Schemas\ConditionTarifaireForm;
use App\Filament\Resources\ConditionsTarifaires\Tables\ConditionsTarifairesTable;
use App\Models\ConditionTarifaire;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

/**
 * Conditions tarifaires (13/12/2026) : lignes des tableaux de tarifs, saisies une fois et affichées par le bloc
 * « Conditions tarifaires » dans les rubriques (pages Crédit, Épargne, Services), sur les fiches concernées et en entier
 * sur /conditions-tarifaires.
 */
class ConditionTarifaireResource extends Resource
{
    use LibellesFrancais, Translatable;

    protected static ?string $model = ConditionTarifaire::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?int $navigationSort = 15;

    /** Rangé sous « Produits et services » dans le menu (sous-entrée, comme dans WordPress). */
    protected static ?string $navigationParentItem = 'Produits et services';

    protected static ?string $modelLabel = 'condition tarifaire';

    protected static ?string $pluralModelLabel = 'conditions tarifaires';

    protected static ?string $navigationLabel = 'Conditions tarifaires';

    protected static ?string $slug = 'conditions-tarifaires';

    protected static ?string $recordTitleAttribute = 'libelle';

    public static function form(Schema $schema): Schema
    {
        return ConditionTarifaireForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ConditionsTarifairesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListConditionsTarifaires::route('/'),
            'create' => CreateConditionTarifaire::route('/create'),
            'edit' => EditConditionTarifaire::route('/{record}/edit'),
        ];
    }
}
