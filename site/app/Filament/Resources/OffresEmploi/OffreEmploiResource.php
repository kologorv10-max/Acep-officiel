<?php

namespace App\Filament\Resources\OffresEmploi;

use App\Filament\Concerns\LibellesFrancais;
use App\Filament\Resources\OffresEmploi\Pages\CreateOffreEmploi;
use App\Filament\Resources\OffresEmploi\Pages\EditOffreEmploi;
use App\Filament\Resources\OffresEmploi\Pages\ListOffresEmploi;
use App\Filament\Resources\OffresEmploi\Schemas\OffreEmploiForm;
use App\Filament\Resources\OffresEmploi\Tables\OffresEmploiTable;
use App\Models\OffreEmploi;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

/** Offres d'emploi : page /recrutements, bloc « Nos recrutements » de Qui sommes-nous, /recrutements/{slug}. */
class OffreEmploiResource extends Resource
{
    use LibellesFrancais, Translatable;

    protected static ?string $model = OffreEmploi::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static string|UnitEnum|null $navigationGroup = 'Recrutement';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'offre d’emploi';

    protected static ?string $pluralModelLabel = 'offres d’emploi';

    protected static ?string $slug = 'offres-emploi';

    protected static ?string $recordTitleAttribute = 'titre';

    public static function form(Schema $schema): Schema
    {
        return OffreEmploiForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OffresEmploiTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOffresEmploi::route('/'),
            'create' => CreateOffreEmploi::route('/create'),
            'edit' => EditOffreEmploi::route('/{record}/edit'),
        ];
    }
}
