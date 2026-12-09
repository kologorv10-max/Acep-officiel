<?php

namespace App\Filament\Resources\Menus;

use App\Enums\EmplacementMenu;
use App\Filament\Concerns\LibellesFrancais;
use App\Filament\Resources\Menus\Pages\EditMenu;
use App\Filament\Resources\Menus\Pages\ListMenus;
use App\Models\Menu;
use App\Support\Icones;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

/**
 * Apparence › Menus (comme WordPress) : un menu par emplacement de l'en-tête et du pied de page, dont on ajoute,
 * ordonne (glisser-déposer) et règle les éléments. La mise en page reste celle du site (partials/menus/*).
 */
class MenuResource extends Resource
{
    use LibellesFrancais, Translatable;

    protected static ?string $model = Menu::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3;

    protected static string|UnitEnum|null $navigationGroup = 'Apparence';

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'Menus';

    protected static ?string $modelLabel = 'menu';

    protected static ?string $pluralModelLabel = 'menus';

    protected static ?string $slug = 'menus';

    public static function getRecordTitle(?Model $record): string
    {
        return $record?->emplacement?->getLabel() ?? 'Menu';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Éléments du menu')->columnSpan(2)
                ->description('Faites glisser un élément (poignée ⇅) ou utilisez les flèches ↑ ↓ pour changer l’ordre ; cliquez sur un élément pour le régler.')
                ->schema([
                    TextInput::make('titre')->label('Titre de la colonne')->maxLength(40)->required(fn (?Menu $record) => (bool) $record?->emplacement->aUnTitre())
                        ->visible(fn (?Menu $record) => (bool) $record?->emplacement->aUnTitre()),
                    self::repeteur('elements', 'Éléments', fn (?Menu $record) => $record?->emplacement ?? EmplacementMenu::Principal, sousMenu: false),
                ]),
            Section::make('Emplacement')->columnSpan(1)->schema([
                Text::make(fn (?Menu $record) => $record?->emplacement->description() ?? ''),
                Text::make('Une page du site se choisit dans la liste ; une adresse personnalisée peut viser une rubrique d’une page (/credit#simulateur), un autre site (https://…, ouvert dans un nouvel onglet), un e-mail (mailto:) ou un téléphone (tel:).'),
                Text::make('Les listes automatiques reprennent les fiches publiées de l’écran Produits et services, dans leur ordre : une nouvelle fiche y apparaît d’elle-même.'),
            ]),
        ]);
    }

    /** Liste d'éléments : celle du menu, ou le sous-menu d'un élément du menu principal. */
    private static function repeteur(string $nom, string $libelle, \Closure $emplacement, bool $sousMenu): Repeater
    {
        return Repeater::make($nom)->label($libelle)
            ->schema(fn (?Menu $record) => self::champs($emplacement($record), $sousMenu))
            // Éléments repliés (une ligne chacun, comme WordPress) : un clic ouvre les réglages de l'élément
            ->reorderable()->reorderableWithButtons()->collapsible()->collapsed()->cloneable()->columns(2)
            ->itemLabel(fn (array $state) => self::libelleElement($state))
            ->addActionLabel($sousMenu ? 'Ajouter un lien au sous-menu' : 'Ajouter un élément')
            ->defaultItems(0);
    }

    private static function champs(EmplacementMenu $emplacement, bool $sousMenu): array
    {
        $principal = $emplacement->aDesSousMenus() && ! $sousMenu;
        $types = ['page' => 'Page du site', 'lien' => 'Adresse personnalisée'];
        if (! $principal) {
            $types['fiches'] = 'Liste automatique de fiches';
        }
        $estListe = fn (Get $get) => $get('type') === 'fiches';

        return [
            Select::make('type')->label('Type')->options($types)->default('page')->required()->live()->selectablePlaceholder(false),
            Select::make('page')->label('Page')->options(fn () => Menu::pagesProposees())->searchable()->live()
                ->visible(fn (Get $get) => $get('type') === 'page')->required(fn (Get $get) => $get('type') === 'page')
                // Libellé proposé : le nom de la page (modifiable)
                ->afterStateUpdated(fn (?string $state, Get $get, Set $set) => blank($get('libelle')) && $state
                    ? $set('libelle', preg_replace('/^Fiche : /', '', Menu::pagesProposees()[$state] ?? '')) : null),
            TextInput::make('lien')->label('Adresse')->placeholder('/credit#simulateur ou https://…')
                ->visible(fn (Get $get) => $get('type') === 'lien')->required(fn (Get $get) => $get('type') === 'lien')
                ->maxLength(300)
                ->rule(fn () => function (string $attribut, $valeur, \Closure $echec) {
                    if (! Menu::lienValide($valeur)) {
                        $echec('Adresse du site (/page ou /page#rubrique), ancre (#rubrique), https://…, mailto: ou tel: seulement.');
                    }
                }),
            Select::make('rubrique')->label('Fiches')->options(Menu::RUBRIQUES)->visible($estListe)->required($estListe),
            TextInput::make('libelle')->label('Libellé')->maxLength(60)
                ->hidden($estListe)->required(fn (Get $get) => $get('type') !== 'fiches')
                ->helperText('Jetons admis : {agences}, {villes}, {telephone}…'),
            ...($sousMenu ? [
                TextInput::make('description')->label('Ligne sous le libellé')->maxLength(60)->hidden($estListe)
                    ->placeholder('ex. Résultat immédiat'),
            ] : []),
            ...(! $principal ? [
                Select::make('icone')->label('Icône')->options(Icones::options())->searchable()->hidden($estListe)
                    ->placeholder($sousMenu ? 'Choisir une icône' : 'Aucune'),
            ] : []),
            ...($principal ? [
                self::repeteur('enfants', 'Sous-menu (facultatif)', fn () => $emplacement, sousMenu: true)->columnSpanFull(),
            ] : []),
        ];
    }

    /** Intitulé d'un élément replié dans la liste. */
    private static function libelleElement(array $state): string
    {
        $type = (string) ($state['type'] ?? 'page');
        if ($type === 'fiches') {
            return Menu::RUBRIQUES[$state['rubrique'] ?? ''] ?? 'Liste automatique de fiches';
        }
        $libelle = trim((string) ($state['libelle'] ?? '')) ?: 'Nouvel élément';
        $sousMenu = count($state['enfants'] ?? []);

        return $libelle.'  →  '.($type === 'lien' ? ($state['lien'] ?? '') : ($state['page'] ?? ''))
            .($sousMenu ? '   ▾ sous-menu de '.$sousMenu.' élément'.($sousMenu > 1 ? 's' : '') : '');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->paginated(false)
            ->columns([
                TextColumn::make('emplacement')->label('Menu')->weight('semibold')
                    ->formatStateUsing(fn (EmplacementMenu $state) => $state->getLabel())
                    ->description(fn (Menu $record) => $record->emplacement->aUnTitre() ? 'Titre : '.$record->titreAffiche() : null),
                TextColumn::make('ou')->label('Où il s’affiche')->wrap()->color('gray')
                    ->state(fn (Menu $record) => $record->emplacement->description()),
                TextColumn::make('nombre')->label('Éléments')->alignCenter()
                    ->state(fn (Menu $record) => count($record->getTranslation('elements', 'fr', false) ?: [])),
            ])
            ->recordActions([EditAction::make()->label('Modifier')]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMenus::route('/'),
            'edit' => EditMenu::route('/{record}/edit'),
        ];
    }
}
