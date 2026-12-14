<?php

namespace App\Filament\Resources\SectionsModeles;

use App\Filament\Concerns\LibellesFrancais;
use App\Filament\Resources\SectionsModeles\Pages\EditeurSection;
use App\Filament\Resources\SectionsModeles\Pages\ListSectionsModeles;
use App\Models\SectionModele;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

/**
 * Sections modèles (« Modèles » d'Elementor) : créées depuis l'éditeur (icône signet d'une section), proposées dans
 * les blocs. Ici : modifier le contenu (éditeur propre, EditeurSection), renommer, partager, exporter et importer
 * (fichier JSON, d'un site à l'autre), supprimer. Une copie libre supprimée ne touche pas les pages (chacune a sa
 * copie) ; une section partagée utilisée par une page ne peut être ni supprimée ni rendue libre.
 */
class SectionModeleResource extends Resource
{
    use LibellesFrancais;

    protected static ?string $model = SectionModele::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookmark;

    protected static string|UnitEnum|null $navigationGroup = 'Site web';

    protected static ?int $navigationSort = 60;

    /** Rangé sous « Pages » dans le menu (sous-entrée, comme dans WordPress). */
    protected static ?string $navigationParentItem = 'Pages';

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
            Toggle::make('partage')->label('Section partagée (modifiée une fois pour toutes les pages)')
                ->visible(fn (?SectionModele $record) => $record?->genre !== 'page')
                ->disabled(fn (?SectionModele $record) => $record?->partage && $record->utilisations() !== [])
                ->helperText(fn (?SectionModele $record) => $record?->partage && $record->utilisations() !== []
                    ? 'Utilisée par : '.implode(', ', $record->utilisations()).'. Pour la rendre libre, retirez-la d’abord de ces contenus (ou « Détacher » dans l’éditeur).'
                    : 'Partagée : les pages affichent toujours sa dernière version. Copie libre : chaque page garde sa propre copie, modifiable.'),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Aucune section modèle')
            ->emptyStateDescription('Dans l’éditeur d’une page, sélectionnez une section puis cliquez sur l’icône signet de sa barre d’outils ; pour une page entière : bouton « Modèles », onglet « Mes modèles ». Ou importez un fichier de modèles.')
            ->columns([
                TextColumn::make('nom')->label('Nom')->searchable()->weight('semibold')
                    ->description(fn (SectionModele $record) => $record->description),
                TextColumn::make('genre')->label('Type')->badge()
                    ->formatStateUsing(fn (string $state) => SectionModele::GENRES[$state] ?? $state)
                    ->color(fn (string $state) => $state === 'page' ? 'info' : 'gray'),
                TextColumn::make('partage')->label('Usage')->badge()
                    ->formatStateUsing(fn (bool $state, SectionModele $record) => $state ? 'Partagée · '.count($record->utilisations()).' contenu(s)' : 'Copie libre')
                    ->color(fn (bool $state) => $state ? 'success' : 'gray')
                    ->tooltip(fn (SectionModele $record) => $record->partage ? (implode(', ', $record->utilisations()) ?: 'Utilisée nulle part pour l’instant') : 'Chaque page qui la reprend en garde une copie modifiable'),
                TextColumn::make('auteur.name')->label('Auteur')->placeholder('—')->color('gray'),
                TextColumn::make('created_at')->label('Créée le')->dateTime('d/m/Y à H:i')->sortable()->color('gray'),
            ])
            ->recordActions([
                Action::make('contenu')->label('Modifier le contenu')->icon(Heroicon::OutlinedPaintBrush)
                    ->url(fn (SectionModele $record) => static::getUrl('editeur', ['record' => $record]))
                    ->visible(fn (SectionModele $record) => static::canEdit($record)),
                EditAction::make()->label('Réglages')->modalHeading('Réglages de la section modèle')
                    ->mutateDataUsing(function (array $data, SectionModele $record) {
                        // Garde-fou serveur : une section partagée utilisée reste partagée
                        if ($record->partage && $record->utilisations() !== []) {
                            $data['partage'] = true;
                        }

                        return $data;
                    }),
                Action::make('exporter')->label('Exporter')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                    ->action(fn (SectionModele $record) => response()->streamDownload(
                        fn () => print (SectionModele::exporter([$record])),
                        'modele-'.str($record->nom)->slug().'.json', ['Content-Type' => 'application/json'])),
                DeleteAction::make()->label('Supprimer')
                    ->modalDescription(fn (SectionModele $record) => $record->partage
                        ? 'La section disparaît de l’éditeur.'
                        : 'Le modèle disparaît de l’éditeur. Les pages qui l’ont déjà repris gardent leur copie.')
                    ->before(function (SectionModele $record, DeleteAction $action) {
                        if ($record->partage && ($pages = $record->utilisations()) !== []) {
                            Notification::make()->danger()->title('Section partagée encore utilisée')
                                ->body('Retirez-la d’abord de : '.implode(', ', $pages).'.')->persistent()->send();
                            $action->cancel();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('exporter')->label('Exporter')->icon(Heroicon::OutlinedArrowDownTray)
                        ->action(fn (Collection $records) => response()->streamDownload(
                            fn () => print (SectionModele::exporter($records)),
                            'modeles-acep-'.now()->format('Y-m-d').'.json', ['Content-Type' => 'application/json']))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('supprimer')->label('Supprimer')->icon(Heroicon::OutlinedTrash)->color('danger')
                        ->requiresConfirmation()->modalHeading('Supprimer les modèles choisis')
                        ->modalDescription('Les copies libres déjà posées dans les pages restent. Une section partagée encore utilisée n’est pas supprimée.')
                        ->action(function (Collection $records) {
                            $gardees = [];
                            $records->each(function (SectionModele $s) use (&$gardees) {
                                if ($s->partage && $s->utilisations() !== []) {
                                    $gardees[] = $s->nom;

                                    return;
                                }
                                $s->delete();
                            });
                            $gardees
                                ? Notification::make()->warning()->title('Sections partagées gardées')->body('Encore utilisées : '.implode(', ', $gardees).'.')->send()
                                : Notification::make()->success()->title('Modèles supprimés')->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSectionsModeles::route('/'),
            'editeur' => EditeurSection::route('/{record}/editeur'),
        ];
    }
}
