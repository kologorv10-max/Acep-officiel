<?php

namespace App\Filament\Resources\PagesSite;

use App\Filament\Concerns\LibellesFrancais;
use App\Filament\Resources\PagesSite\Pages\CreatePageSite;
use App\Filament\Resources\PagesSite\Pages\EditeurPage;
use App\Filament\Resources\PagesSite\Pages\EditPageSite;
use App\Filament\Resources\PagesSite\Pages\ListPagesSite;
use App\Models\PageSite;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Pages du site construites avec l'éditeur visuel GrapesJS (≈ « Pages » de WordPress avec Elementor).
 * Réglages (titre, adresse, description, diffusion) dans la fiche ; contenu dans l'éditeur plein écran.
 */
class PageSiteResource extends Resource
{
    use LibellesFrancais;

    protected static ?string $model = PageSite::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static string|UnitEnum|null $navigationGroup = 'Site web';

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'Pages';

    protected static ?string $modelLabel = 'page';

    protected static ?string $pluralModelLabel = 'pages';

    protected static ?string $slug = 'pages';

    protected static ?string $recordTitleAttribute = 'titre';

    /** Recherche globale du back office (en haut de l'écran) : champs cherchés, sans distinction de majuscules ni d'accents. */
    public static function getGloballySearchableAttributes(): array
    {
        return ['titre', 'slug'];
    }

    public static function getGlobalSearchResultDetails(\Illuminate\Database\Eloquent\Model $record): array
    {
        return ['Adresse' => parse_url($record->url(), PHP_URL_PATH) ?: '/', 'État' => $record->publie ? 'Publiée' : 'Brouillon'];
    }

    /** Les éléments à la corbeille ne sortent pas dans la recherche globale. */
    public static function getGlobalSearchEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getGlobalSearchEloquentQuery()->withoutTrashed();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Page')->columnSpan(2)->schema([
                TextInput::make('titre')->label('Titre de la page')->required()->maxLength(90)
                    ->helperText('Affiché dans l’onglet du navigateur et dans les résultats de recherche.')
                    ->live(onBlur: true)
                    ->afterStateUpdated(function ($state, callable $set, callable $get, ?PageSite $record) {
                        if (! $record && blank($get('slug'))) {
                            $set('slug', Str::slug((string) $state));
                        }
                    }),
                TextInput::make('slug')->label('Adresse de la page')->prefix(url('/').'/')->required()->maxLength(80)
                    ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                    ->unique(ignoreRecord: true)
                    ->rule(fn (?PageSite $record) => function (string $attribut, $valeur, Closure $echec) use ($record) {
                        if (! $record?->estReprise() && PageSite::adresseOccupee((string) $valeur)) {
                            $echec('Cette adresse est déjà utilisée par une page du site. Choisissez-en une autre.');
                        }
                    })
                    ->validationMessages(['regex' => 'Lettres minuscules sans accents, chiffres et tirets seulement (exemple : nos-engagements).'])
                    // Page du code reprise dans l'éditeur : servie à son adresse d'origine, qui ne change pas
                    ->disabled(fn (?PageSite $record) => (bool) $record?->estReprise())->dehydrated(fn (?PageSite $record) => ! $record?->estReprise())
                    ->helperText(fn (?PageSite $record) => $record?->estReprise()
                        ? 'Page du site reprise dans l’éditeur : elle reste à son adresse d’origine, '.$record->url().'.'
                        : 'Une page déjà diffusée ne doit plus changer d’adresse.'),
                Textarea::make('meta_description')->label('Description pour les moteurs de recherche')->rows(2)->maxLength(160)
                    ->helperText('160 caractères au plus : le résumé affiché par Google sous le titre.'),
            ]),
            Section::make('Diffusion')->columnSpan(1)->schema([
                Toggle::make('publie')->label('Page visible sur le site')
                    ->helperText('Le bouton « Publier » de l’éditeur rend la page visible. Désactivé : l’adresse répond « page introuvable ».')
                    ->visible(fn (?PageSite $record) => $record !== null),
                DateTimePicker::make('publie_le')->label('Mise en ligne le')->seconds(false)->native(false)->displayFormat('d/m/Y H:i')
                    ->helperText('Vide : dès la publication. Date à venir : la page apparaît toute seule ce jour-là.')
                    ->visible(fn (?PageSite $record) => $record !== null),
                Text::make(fn (?PageSite $record) => $record ? 'Adresse : '.$record->url() : 'Après la création, l’éditeur visuel s’ouvre pour construire la page.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        // Liste à la façon de WordPress : titre et état, liens d'action au survol, auteur, date ; actions groupées ;
        // corbeille (onglet de ListPagesSite)
        return $table
            ->extraAttributes(['class' => 'acep-liste-wp'])
            ->defaultSort('updated_at', 'desc')
            ->striped()
            ->paginated([20, 50, 100])
            ->recordUrl(null)
            ->emptyStateHeading('Aucune page')
            ->emptyStateDescription('Créez une page avec « Ajouter ».')
            ->columns([
                TextColumn::make('titre')->label('Titre')->sortable()
                    ->searchable(query: fn (Builder $query, string $search) => $query->where(fn ($r) => $r->whereContient('titre', $search)->orWhereContient('slug', $search)))
                    // HtmlString (et non html(), qui nettoierait les wire:click des liens d'action) : vue à valeurs échappées
                    ->formatStateUsing(fn (PageSite $record) => new HtmlString(view('filament.pages-site.ligne-titre', [
                        'page' => $record,
                        'mention' => self::mention($record),
                        'editeur' => static::canEdit($record) && ! $record->trashed() ? static::getUrl('editeur', ['record' => $record]) : null,
                        'reglages' => static::canEdit($record) && ! $record->trashed() ? static::getUrl('edit', ['record' => $record]) : null,
                        'voir' => $record->estEnLigne() && ! $record->trashed() ? $record->url() : null,
                    ])->render())),
                TextColumn::make('slug')->label('Adresse')->formatStateUsing(fn (string $state) => '/'.$state)->color('gray'),
                TextColumn::make('auteur.name')->label('Auteur')->placeholder('—')->color('gray'),
                TextColumn::make('updated_at')->label('Date')->sortable()
                    ->formatStateUsing(fn (PageSite $record) => new HtmlString(e(self::libelleDate($record)).'<br>'
                        .e(($record->estProgrammee() ? $record->publie_le : ($record->publie ? ($record->publie_le ?? $record->updated_at) : $record->updated_at))->format('d/m/Y à H:i'))))
                    ->color('gray'),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('editeur')->label('Modifier avec l’éditeur')->icon(Heroicon::OutlinedPaintBrush)
                        ->url(fn (PageSite $record) => static::getUrl('editeur', ['record' => $record]))
                        ->visible(fn (PageSite $record) => static::canEdit($record) && ! $record->trashed()),
                    EditAction::make()->label('Réglages')->icon(Heroicon::OutlinedCog6Tooth)
                        ->visible(fn (PageSite $record) => ! $record->trashed()),
                    Action::make('voir')->label('Voir')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->url(fn (PageSite $record) => $record->url(), shouldOpenInNewTab: true)
                        ->visible(fn (PageSite $record) => $record->estEnLigne() && ! $record->trashed()),
                    DeleteAction::make('corbeille')->label('Mettre à la corbeille')->icon(Heroicon::OutlinedTrash)
                        ->modalHeading('Mettre la page à la corbeille')
                        ->modalDescription('L’adresse répondra « page introuvable ». La page reste récupérable '.PageSite::JOURS_CORBEILLE.' jours dans la corbeille.')
                        ->modalSubmitActionLabel('Mettre à la corbeille')
                        ->successNotificationTitle('Page mise à la corbeille'),
                    RestoreAction::make('restaurer')->label('Restaurer')->successNotificationTitle('Page restaurée'),
                    ForceDeleteAction::make('supprimer')->label('Supprimer définitivement')
                        ->modalDescription('La page et toutes ses versions sont supprimées définitivement. Impossible de revenir en arrière.'),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('publier')->label('Publier')->icon(Heroicon::OutlinedGlobeAlt)
                        ->requiresConfirmation()->modalDescription('Les brouillons des pages choisies sont mis en ligne.')
                        ->authorize(fn () => auth()->user()?->can('update', new PageSite))
                        ->action(function (Collection $pages) {
                            $pages->each(function (PageSite $page) {
                                foreach (array_keys(PageSite::LANGUES) as $langue) {
                                    if (filled($page->getTranslation('brouillon_html', $langue, false))) {
                                        $page->publier($langue, auth()->id());
                                    }
                                }
                            });
                            Notification::make()->success()->title('Pages publiées')->send();
                        })->deselectRecordsAfterCompletion(),
                    BulkAction::make('depublier')->label('Dépublier')->icon(Heroicon::OutlinedEyeSlash)
                        ->requiresConfirmation()->modalDescription('Les pages choisies ne sont plus visibles sur le site (leur contenu est conservé).')
                        ->authorize(fn () => auth()->user()?->can('update', new PageSite))
                        ->action(function (Collection $pages) {
                            $pages->each->update(['publie' => false]);
                            Notification::make()->success()->title('Pages dépubliées')->send();
                        })->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make()->label('Mettre à la corbeille'),
                    RestoreBulkAction::make()->label('Restaurer'),
                    ForceDeleteBulkAction::make()->label('Supprimer définitivement'),
                ]),
            ]);
    }

    /** Mention à droite du titre, comme WordPress. */
    private static function mention(PageSite $page): ?string
    {
        return match (true) {
            $page->trashed() => null,
            ! $page->publie => 'Brouillon',
            $page->estProgrammee() => 'Programmée',
            $page->brouillonEnAttente('fr') => 'Modifications non publiées',
            default => null,
        };
    }

    private static function libelleDate(PageSite $page): string
    {
        return match (true) {
            $page->trashed() => 'Dans la corbeille',
            $page->estProgrammee() => 'Programmée',
            $page->publie => 'Publiée',
            default => 'Dernière modification',
        };
    }

    /** Corbeille comprise : les onglets de la liste choisissent. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPagesSite::route('/'),
            'create' => CreatePageSite::route('/create'),
            'edit' => EditPageSite::route('/{record}/edit'),
            'editeur' => EditeurPage::route('/{record}/editeur'),
        ];
    }
}
