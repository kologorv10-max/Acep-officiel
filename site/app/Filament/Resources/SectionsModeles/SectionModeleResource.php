<?php

namespace App\Filament\Resources\SectionsModeles;

use App\Filament\Concerns\LibellesFrancais;
use App\Filament\Resources\SectionsModeles\Pages\ListSectionsModeles;
use App\Models\SectionModele;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Sections modèles (« Modèles » d'Elementor) : créées depuis l'éditeur (icône signet d'une section), proposées dans
 * les blocs. Ici : renommer, décrire, supprimer. Supprimer une section modèle ne touche pas les pages qui l'ont
 * reprise (chacune en a sa copie).
 */
class SectionModeleResource extends Resource
{
    use LibellesFrancais;

    protected static ?string $model = SectionModele::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookmark;

    protected static string|UnitEnum|null $navigationGroup = 'Site web';

    protected static ?int $navigationSort = 60;

    protected static ?string $navigationLabel = 'Sections modèles';

    protected static ?string $modelLabel = 'section modèle';

    protected static ?string $pluralModelLabel = 'sections modèles';

    protected static ?string $slug = 'sections-modeles';

    protected static ?string $recordTitleAttribute = 'nom';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nom')->label('Nom (affiché dans le panneau des blocs)')->required()->maxLength(80),
            TextInput::make('description')->label('Description (au survol du bloc)')->maxLength(200),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Aucune section modèle')
            ->emptyStateDescription('Dans l’éditeur d’une page, sélectionnez une section puis cliquez sur l’icône signet de sa barre d’outils ; pour une page entière : bouton « Modèles », onglet « Mes modèles ».')
            ->columns([
                TextColumn::make('nom')->label('Nom')->searchable()->weight('semibold')
                    ->description(fn (SectionModele $record) => $record->description),
                TextColumn::make('genre')->label('Type')->badge()
                    ->formatStateUsing(fn (string $state) => SectionModele::GENRES[$state] ?? $state)
                    ->color(fn (string $state) => $state === 'page' ? 'info' : 'gray'),
                TextColumn::make('auteur.name')->label('Auteur')->placeholder('—')->color('gray'),
                TextColumn::make('created_at')->label('Créée le')->dateTime('d/m/Y à H:i')->sortable()->color('gray'),
            ])
            ->recordActions([
                EditAction::make()->label('Renommer')->modalHeading('Renommer la section modèle'),
                DeleteAction::make()->label('Supprimer')
                    ->modalDescription('Le modèle disparaît de l’éditeur. Les pages qui l’ont déjà repris gardent leur copie.'),
            ])
            ->toolbarActions([DeleteBulkAction::make()->label('Supprimer')]);
    }

    public static function getPages(): array
    {
        return ['index' => ListSectionsModeles::route('/')];
    }
}
