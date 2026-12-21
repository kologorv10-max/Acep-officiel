<?php

namespace App\Filament\Resources\GrillesSimulateur;

use App\Enums\TypeGrille;
use App\Filament\Concerns\LibellesFrancais;
use App\Filament\Resources\GrillesSimulateur\Pages\CreateGrilleSimulateur;
use App\Filament\Resources\GrillesSimulateur\Pages\EditGrilleSimulateur;
use App\Filament\Resources\GrillesSimulateur\Pages\ListGrillesSimulateur;
use App\Filament\Resources\Produits\ProduitResource;
use App\Models\GrilleSimulateur;
use App\Support\GrillesEnVigueur;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Produits et services › Grilles des simulateurs (étape 6a) : taux du simulateur de crédit et formules du simulateur d'épargne,
 * par versions datées. Préparer un changement de taux : « Nouvelle version » avec une date d'effet future ; le site
 * l'applique de lui-même ce jour-là. Les versions remplacées restent en lecture seule (historique).
 */
class GrilleSimulateurResource extends Resource
{
    use LibellesFrancais;

    protected static ?string $model = GrilleSimulateur::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static string|UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?int $navigationSort = 16;

    /**
     * Sous-entrée de « Produits et services » (affichée quand la rubrique est ouverte), seulement pour un compte qui voit
     * cette entrée : Filament fait disparaître une sous-entrée dont le parent est absent (rôle Technique). Sinon, entrée
     * simple du groupe Contenus. Renommer « Produits et services » oblige à changer ce libellé.
     */
    public static function getNavigationParentItem(): ?string
    {
        return ProduitResource::canViewAny() ? 'Produits et services' : null;
    }

    protected static ?string $modelLabel = 'grille de simulateur';

    protected static ?string $pluralModelLabel = 'grilles des simulateurs';

    protected static ?string $slug = 'grilles-simulateurs';

    public static function form(Schema $schema): Schema
    {
        $estCredit = fn (Get $get) => ($get('type') instanceof TypeGrille ? $get('type')->value : $get('type')) === TypeGrille::Credit->value;

        return $schema->columns(1)->components([
            Section::make()->columns(3)->schema([
                Select::make('type')->label('Simulateur')->options(TypeGrille::class)->required()->live()->native(false)
                    ->disabledOn('edit'),
                DatePicker::make('date_effet')->label('Date d’effet')->required()->native(false)->displayFormat('d/m/Y')
                    ->helperText('Appliquée sur le site à partir de ce jour (une date future prépare un changement de taux).'),
                Toggle::make('officielle')->label('Grille officielle (validée par ACEP)')->inline(false)
                    ->helperText('Non cochée : le site présente le taux comme « indicatif ».'),
                TextInput::make('note')->label('Note interne')->maxLength(250)->columnSpanFull()
                    ->placeholder('Ex. : barème communiqué par la direction le …'),
            ]),
            Section::make('Simulateur de crédit')->visible($estCredit)->columns(2)->schema([
                TextInput::make('parametres.taux_mensuel')->label('Taux mensuel (Crédit TPE et TPE Plus)')->suffix('% par mois')->numeric()
                    ->required($estCredit)->minValue(0.01)->maxValue(10)->step(0.0001)
                    ->helperText('Hors taxes, dégressif : mensualité calculée à échéances constantes. Accueil, page Crédit et fiches de crédit.'),
                TextInput::make('parametres.taux_mensuel_pme')->label('Taux mensuel (Crédit PME)')->suffix('% par mois')->numeric()
                    ->minValue(0.01)->maxValue(10)->step(0.0001)
                    ->helperText('Appliqué quand l’activité « Entreprise (PME) » est choisie et sur la fiche du Crédit PME. Vide : taux TPE.'),
                Repeater::make('parametres.frais_gestion')->label('Frais de gestion TPE et TPE Plus (selon la durée)')->addActionLabel('Ajouter un palier')
                    ->columns(2)->defaultItems(0)->reorderable(false)
                    ->itemLabel(fn (array $state) => is_numeric($state['taux'] ?? null) ? (filled($state['jusqua_mois'] ?? null) ? 'Jusqu’à '.$state['jusqua_mois'].' mois' : 'Au-delà').' : '.GrillesEnVigueur::pourcentage((float) $state['taux']).' %' : null)
                    ->schema([
                        TextInput::make('jusqua_mois')->label('Jusqu’à')->suffix('mois')->integer()->minValue(1)->maxValue(240)
                            ->helperText('Vide : toutes les durées au-delà des autres paliers.'),
                        TextInput::make('taux')->label('Frais')->suffix('% du montant')->numeric()->required()->minValue(0)->maxValue(20)->step(0.01),
                    ]),
                TextInput::make('parametres.frais_gestion_pme')->label('Frais de gestion (Crédit PME)')->suffix('% du montant')->numeric()
                    ->minValue(0)->maxValue(20)->step(0.01)->helperText('Hors taxes. Vide : paliers TPE.'),
            ]),
            Section::make('Simulateur d’épargne')->hidden($estCredit)->schema([
                Repeater::make('parametres.formules')->label('Formules proposées')->addActionLabel('Ajouter une formule')
                    ->required(fn (Get $get) => ! $estCredit($get))->minItems(1)->reorderable()->collapsible()
                    ->itemLabel(fn (array $state) => filled($state['nom'] ?? null) ? GrillesEnVigueur::libelleFormule($state + ['taux' => 0]) : null)
                    ->columns(3)
                    ->schema([
                        TextInput::make('nom')->label('Nom affiché')->required()->maxLength(80)->columnSpan(2),
                        TextInput::make('cle')->label('Identifiant')->required()->maxLength(30)->regex('/^[a-z0-9-]+$/')->distinct()
                            ->helperText('Repris par les fiches produits (dat, mbeog…). Ne pas changer.'),
                        TextInput::make('taux')->label('Taux annuel')->suffix('%')->numeric()->required()->minValue(0)->maxValue(30)->step(0.1),
                        Toggle::make('jusqua')->label('Affiché « jusqu’à »')->inline(false),
                        Select::make('mode')->label('Versements')->required()->native(false)
                            ->options(['periodique' => 'Dépôt de départ et versements mensuels', 'unique' => 'Dépôt unique']),
                        TextInput::make('duree_fixe')->label('Durée imposée')->suffix('mois')->integer()->minValue(1)->maxValue(240)
                            ->helperText('Vide : durée choisie par le visiteur.'),
                        TextInput::make('duree_min')->label('Durée minimale')->suffix('mois')->integer()->minValue(1)->maxValue(120)
                            ->helperText('Conditions tarifaires ; vide : 6 mois.'),
                        TextInput::make('duree_max')->label('Durée maximale')->suffix('mois')->integer()->minValue(1)->maxValue(120)->gte('duree_min')
                            ->helperText('Vide : pas de maximum (120 mois dans le simulateur).'),
                    ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('date_effet', 'desc')
            ->columns([
                TextColumn::make('type')->label('Simulateur')->badge(),
                TextColumn::make('date_effet')->label('Date d’effet')->date('d/m/Y')->sortable(),
                TextColumn::make('etat')->label('État')->badge()->state(fn (GrilleSimulateur $g) => $g->etat())
                    ->color(fn (string $state) => match ($state) {
                        'En vigueur' => 'success', 'À venir' => 'info', default => 'gray'
                    }),
                TextColumn::make('officielle')->label('Statut')->badge()
                    ->formatStateUsing(fn (bool $state) => $state ? 'Officielle' : 'Exemple (indicatif)')
                    ->color(fn (bool $state) => $state ? 'success' : 'warning'),
                TextColumn::make('resume')->label('Taux')->state(fn (GrilleSimulateur $g) => $g->type === TypeGrille::Credit
                    ? array_filter(['TPE : '.GrillesEnVigueur::pourcentage((float) ($g->parametres['taux_mensuel'] ?? 0), 4).' % par mois',
                        filled($g->parametres['taux_mensuel_pme'] ?? null) ? 'PME : '.GrillesEnVigueur::pourcentage((float) $g->parametres['taux_mensuel_pme'], 4).' % par mois' : null])
                    : collect($g->parametres['formules'] ?? [])->map(fn ($f) => GrillesEnVigueur::libelleFormule($f))->all())
                    ->listWithLineBreaks()->width('34%'),
                TextColumn::make('note')->label('Note')->placeholder('—')->toggleable(isToggledHiddenByDefault: true)->wrap(),
            ])
            ->filters([SelectFilter::make('type')->label('Simulateur')->options(TypeGrille::class)])
            ->recordActions([
                Action::make('nouvelleVersion')->label('Nouvelle version')->icon(Heroicon::OutlinedDocumentDuplicate)->color('gray')
                    ->visible(fn (GrilleSimulateur $g) => auth()->user()->can('create', GrilleSimulateur::class))
                    ->modalDescription('Copie de cette grille, à modifier, appliquée à partir de la date choisie.')
                    ->schema([DatePicker::make('date_effet')->label('Date d’effet')->required()->native(false)->displayFormat('d/m/Y')->default(today()->addDay())])
                    ->action(function (GrilleSimulateur $g, array $data, $livewire) {
                        $copie = $g->replicate()->fill(['date_effet' => $data['date_effet'], 'note' => null]);
                        $copie->save();
                        $livewire->redirect(static::getUrl('edit', ['record' => $copie]));
                    }),
                EditAction::make()->visible(fn (GrilleSimulateur $g) => $g->etat() !== 'Remplacée'),
                DeleteAction::make()->visible(fn (GrilleSimulateur $g) => $g->date_effet->isFuture()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGrillesSimulateur::route('/'),
            'create' => CreateGrilleSimulateur::route('/create'),
            'edit' => EditGrilleSimulateur::route('/{record}/edit'),
        ];
    }
}
