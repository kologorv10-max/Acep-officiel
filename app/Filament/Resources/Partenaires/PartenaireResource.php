<?php

namespace App\Filament\Resources\Partenaires;

use App\Filament\Concerns\LibellesFrancais;
use App\Filament\Resources\Partenaires\Pages\CreatePartenaire;
use App\Filament\Resources\Partenaires\Pages\EditPartenaire;
use App\Filament\Resources\Partenaires\Pages\ListPartenaires;
use App\Filament\Resources\Partenaires\Schemas\PartenaireForm;
use App\Filament\Resources\Partenaires\Tables\PartenairesTable;
use App\Models\Partenaire;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/** Partenaires : logos du bas de l'accueil et de Qui sommes-nous (bloc de données « Logos des partenaires »). */
class PartenaireResource extends Resource
{
    use LibellesFrancais;

    protected static ?string $model = Partenaire::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static string|UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?int $navigationSort = 60;

    protected static ?string $modelLabel = 'partenaire';

    protected static ?string $pluralModelLabel = 'partenaires';

    protected static ?string $navigationLabel = 'Partenaires';

    protected static ?string $slug = 'partenaires';

    protected static ?string $recordTitleAttribute = 'nom';

    public static function form(Schema $schema): Schema
    {
        return PartenaireForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PartenairesTable::configure($table);
    }

    /** Champ « nouveau_logo » du formulaire : devient le logo s'il est rempli (sinon le logo actuel est gardé). */
    public static function logoDepose(array $data): array
    {
        if (filled($data['nouveau_logo'] ?? null)) {
            $data['logo'] = $data['nouveau_logo'];
        }
        unset($data['nouveau_logo']);

        return $data;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPartenaires::route('/'),
            'create' => CreatePartenaire::route('/create'),
            'edit' => EditPartenaire::route('/{record}/edit'),
        ];
    }
}
