<?php

namespace App\Filament\Resources\Agences;

use App\Filament\Concerns\LibellesFrancais;
use App\Filament\Resources\Agences\Pages\CreateAgence;
use App\Filament\Resources\Agences\Pages\EditAgence;
use App\Filament\Resources\Agences\Pages\ListAgences;
use App\Filament\Resources\Agences\Schemas\AgenceForm;
use App\Filament\Resources\Agences\Tables\AgencesTable;
use App\Models\Agence;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

/** Agences du réseau : liste et carte du site (pages Agences et accueil). */
class AgenceResource extends Resource
{
    use LibellesFrancais, Translatable;

    protected static ?string $model = Agence::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?int $navigationSort = 20;

    protected static ?string $modelLabel = 'agence';

    protected static ?string $pluralModelLabel = 'agences';

    protected static ?string $navigationLabel = 'Agences';

    protected static ?string $slug = 'agences';

    protected static ?string $recordTitleAttribute = 'nom';

    /** Recherche globale du back office (en haut de l'écran) : champs cherchés, sans distinction de majuscules ni d'accents. */
    public static function getGloballySearchableAttributes(): array
    {
        return ['nom', 'quartier', 'ville'];
    }

    public static function getGlobalSearchResultDetails(\Illuminate\Database\Eloquent\Model $record): array
    {
        return ['Ville' => $record->ville, 'Quartier' => $record->quartier ?: '—'];
    }

    public static function form(Schema $schema): Schema
    {
        return AgenceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AgencesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAgences::route('/'),
            'create' => CreateAgence::route('/create'),
            'edit' => EditAgence::route('/{record}/edit'),
        ];
    }
}
