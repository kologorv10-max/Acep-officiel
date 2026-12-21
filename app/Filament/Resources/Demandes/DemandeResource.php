<?php

namespace App\Filament\Resources\Demandes;

use App\Enums\StatutDemande;
use App\Enums\TypeDemande;
use App\Filament\Concerns\ChercheTelephone;
use App\Filament\Concerns\LibellesFrancais;
use App\Filament\Resources\Demandes\Pages\ListDemandes;
use App\Filament\Resources\Demandes\Pages\ViewDemande;
use App\Models\Agence;
use App\Models\Demande;
use App\Models\DemandeEvenement;
use App\Support\FichiersPrives;
use App\Support\SimulationRappel;
use App\Support\Telephone;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\HtmlString;
use UnitEnum;

/**
 * Relation client › Demandes : dossiers déposés sur le site (« Être rappelé », crédit, compte, contact, signalement).
 * Consultation et traitement seulement : le personnel fait avancer le dossier (historique, e-mail au client), l'attribue,
 * note en interne ; il ne crée, ne modifie ni ne supprime jamais les données du déposant.
 */
class DemandeResource extends Resource
{
    use ChercheTelephone;
    use LibellesFrancais;

    protected static ?string $model = Demande::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Relation client';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'demande';

    protected static ?string $pluralModelLabel = 'demandes';

    protected static ?string $recordTitleAttribute = 'numero';

    public static function getNavigationBadge(): ?string
    {
        $nombre = Demande::where('statut', StatutDemande::Recue)->count();

        return $nombre ? (string) $nombre : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Dossiers reçus, à prendre en charge';
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['numero', 'nom', 'prenom', 'telephone', 'email'];
    }

    public static function infolist(Schema $schema): Schema
    {
        // Paramètre nommé $state : Filament injecte la valeur par son nom
        $fcfa = fn ($state) => $state ? number_format((int) $state, 0, ',', ' ').' FCFA' : null;
        $credit = fn (Demande $d) => $d->type === TypeDemande::Credit;

        return $schema->columns(3)->components([
            // Colonne de gauche : le dossier, puis la simulation éventuelle (rappel demandé depuis un simulateur)
            Group::make([
                Section::make('Dossier')->columns(2)->schema([
                    TextEntry::make('type')->label('Nature')->badge(),
                    TextEntry::make('statut')->label('État')->badge()
                        ->formatStateUsing(fn (Demande $d) => $d->libelleStatut()),
                    TextEntry::make('produit')->label('Produit')->placeholder('Non précisé')
                        ->visible(fn (Demande $d) => in_array($d->type, [TypeDemande::Credit, TypeDemande::Compte], true)),
                    TextEntry::make('montant')->label('Montant souhaité')->formatStateUsing($fcfa)->visible($credit),
                    TextEntry::make('duree_mois')->label('Durée souhaitée')->suffix(' mois')->visible($credit),
                    TextEntry::make('message')
                        ->label(fn (Demande $d) => match ($d->type) {
                            TypeDemande::Credit => 'Objet du financement',
                            TypeDemande::Signalement => 'Description du problème',
                            default => 'Message',
                        })
                        ->columnSpanFull()->placeholder('—')
                        ->visible(fn (Demande $d) => $d->type !== TypeDemande::Rappel),
                    TextEntry::make('reponses')->label('Réponses au formulaire')->columnSpanFull()
                        ->state(fn (Demande $d) => $d->reponses()
                            ? new HtmlString(collect($d->reponses())->map(fn ($v, $l) => '<strong>'.e($l).'</strong> : '.e($v))->implode('<br>'))
                            : null)
                        ->placeholder('—'),
                    TextEntry::make('pieces')->label('Pièces jointes')->columnSpanFull()
                        ->state(fn (Demande $d) => FichiersPrives::liens($d->getMedia('pieces')))
                        ->placeholder('Aucune'),
                ]),
                Section::make('Simulation faite par le client')->columns(2)
                    ->description('Recalculée par le site avec la grille en vigueur au moment de l’envoi. Estimation non contractuelle.')
                    ->visible(fn (Demande $d) => $d->simulation() !== null)
                    ->schema(fn (Demande $d) => collect(SimulationRappel::lignes($d->simulation()))
                        ->map(fn (string $valeur, string $libelle) => TextEntry::make('simulation_'.md5($libelle))->label($libelle)->state($valeur))
                        ->values()->all()),
            ])->columnSpan(2),
            Section::make('Déposant et suivi')->columnSpan(1)->schema([
                TextEntry::make('numero')->label('Numéro')->copyable()->weight('bold'),
                TextEntry::make('created_at')->label('Déposé le')->dateTime('d/m/Y à H:i'),
                TextEntry::make('nom_complet')->label('Nom')->state(fn (Demande $d) => $d->nomComplet()),
                TextEntry::make('telephone')->label('Téléphone')->copyable()
                    ->url(fn (Demande $d) => 'tel:'.$d->telephoneInternational()),
                TextEntry::make('statut_public')->label('État vu par le client')->badge()->color('warning')
                    ->state(fn (Demande $d) => $d->libelleStatutPublic())
                    ->visible(fn (Demande $d) => $d->statutPublic() !== $d->statut),
                TextEntry::make('email')->label('E-mail')->placeholder('Non communiqué')->copyable(),
                TextEntry::make('agence.nom')->label('Agence choisie')->placeholder('—'),
                TextEntry::make('responsable.name')->label('Responsable')->placeholder('Non attribué'),
                TextEntry::make('page_origine')->label('Envoyé depuis la page')->placeholder('—'),
                TextEntry::make('consentement_le')->label('Consentement')->dateTime('d/m/Y à H:i')
                    ->placeholder('Formulaire sans case de consentement (rappel uniquement)'),
            ]),
            Section::make('Historique')->columnSpanFull()
                ->description('Les étapes « visibles du client » apparaissent au suivi public (page Demande) et lui sont envoyées par e-mail.')
                ->schema([
                    RepeatableEntry::make('evenements')->hiddenLabel()->contained(false)->columns(4)->schema([
                        TextEntry::make('created_at')->label('Le')->dateTime('d/m/Y à H:i'),
                        TextEntry::make('statut')->label('État')->placeholder('Inchangé')
                            ->formatStateUsing(fn (?StatutDemande $state, DemandeEvenement $record) => $state?->libellePour($record->demande->type)),
                        TextEntry::make('commentaire')->label('Commentaire')->placeholder('—'),
                        TextEntry::make('visible_client')->label('Visibilité')
                            ->formatStateUsing(fn (bool $state, DemandeEvenement $record) => ($state ? 'Visible du client' : 'Interne').($record->auteur ? ' · '.$record->auteur->name : ' · site')),
                    ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->defaultPaginationPageOption(25)
            ->recordUrl(fn (Demande $d) => static::getUrl('view', ['record' => $d]))
            ->columns([
                // Sur téléphone : le dossier en une colonne (déposant, nature, date, téléphone) et son état
                TextColumn::make('dossier')->label('Dossier')->weight('bold')->wrap()->hiddenFrom('md')
                    ->state(fn (Demande $d) => $d->nomComplet())
                    ->description(fn (Demande $d) => $d->type->getLabel().' · '.$d->created_at->format('d/m H:i').' · '.$d->telephone),
                TextColumn::make('numero')->label('Numéro')->searchable()->weight('bold')->visibleFrom('md'),
                TextColumn::make('created_at')->label('Déposé le')->dateTime('d/m/Y H:i')->sortable()->visibleFrom('md'),
                TextColumn::make('type')->label('Nature')->badge()->visibleFrom('md')
                    ->description(fn (Demande $d) => $d->simulation() ? 'Après simulation : '.SimulationRappel::resume($d->simulation()) : null),
                TextColumn::make('nom')->label('Déposant')->searchable(query: fn (Builder $query, string $search) => Telephone::chercher(
                    $query->whereContient('nom', $search)->orWhereContient('prenom', $search)->orWhereContient('email', $search)->orWhereContient('telephone', $search),
                    $search,
                ))
                    ->state(fn (Demande $d) => $d->nomComplet())->description(fn (Demande $d) => $d->telephone)->visibleFrom('md'),
                TextColumn::make('agence.nom')->label('Agence')->placeholder('—')->visibleFrom('lg')->toggleable(),
                TextColumn::make('montant')->label('Montant')->numeric(locale: 'fr')->suffix(' FCFA')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('statut')->label('État')->badge()->sortable()
                    ->formatStateUsing(fn (Demande $d) => $d->libelleStatut()),
                TextColumn::make('responsable.name')->label('Responsable')->placeholder('—')->visibleFrom('lg')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('dossiers')->label('Dossiers')
                    ->options(['miens' => 'Mes dossiers', 'libres' => 'Non attribués'])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'miens' => $query->where('responsable_id', auth()->id()),
                        'libres' => $query->whereNull('responsable_id'),
                        default => $query,
                    }),
                SelectFilter::make('statut')->label('État')->options(StatutDemande::class)->multiple(),
                SelectFilter::make('type')->label('Nature')->options(TypeDemande::class),
                Filter::make('apres_simulation')->label('Rappels demandés après une simulation')->toggle()
                    ->query(fn (Builder $query) => $query->whereNotNull('donnees->simulation')),
                SelectFilter::make('agence_id')->label('Agence')->options(fn () => Agence::orderBy('ordre')->get()->pluck('nom', 'id')->all()),
                SelectFilter::make('responsable_id')->label('Responsable')->relationship('responsable', 'name'),
                Filter::make('periode')->label('Période')
                    ->schema([DatePicker::make('du')->label('Du'), DatePicker::make('au')->label('Au')])
                // Paramètre nommé $query : Filament y passe la requête de la liste (un autre nom reçoit une requête sans effet)
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['du'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '>=', $d))
                        ->when($data['au'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '<=', $d))),
            ])
            ->recordActions([ViewAction::make()->label('Traiter')->extraAttributes(['class' => 'acep-masque-tel'])])
            ->toolbarActions([BulkActionGroup::make([
                BulkAction::make('prendre')->label('Prendre en charge')->icon(Heroicon::OutlinedHandRaised)
                    ->requiresConfirmation()
                    ->modalDescription('Vous devenez responsable des dossiers choisis. Ceux à l’état « Reçue » passent à l’étape suivante et les clients en sont informés. Un dossier déjà attribué à une autre personne n’est pas modifié.')
                    ->authorize(fn () => auth()->user()?->can('update', new Demande))
                    ->action(function (Collection $records) {
                        $libres = $records->filter(fn (Demande $d) => in_array($d->responsable_id, [null, auth()->id()], true)
                            && ! in_array($d->statut, [StatutDemande::Finalisee, StatutDemande::SansSuite], true));
                        $libres->each->prendreEnCharge(auth()->user());
                        $autres = $records->count() - $libres->count();
                        Notification::make()->success()->title($libres->count().' dossier(s) pris en charge')
                            ->body($autres ? $autres.' dossier(s) déjà attribué(s) ou terminé(s) : inchangé(s).' : null)->send();
                    })->deselectRecordsAfterCompletion(),
                BulkAction::make('attribuer')->label('Attribuer à…')->icon(Heroicon::OutlinedUserPlus)
                    ->authorize(fn () => auth()->user()?->can('update', new Demande))
                    ->schema([Select::make('responsable_id')->label('Responsable')->searchable()->required()->options(fn () => Demande::agents())])
                    ->action(function (Collection $records, array $data) {
                        $records->each->update(['responsable_id' => (int) $data['responsable_id']]);
                        Notification::make()->success()->title($records->count().' dossier(s) attribué(s)')->send();
                    })->deselectRecordsAfterCompletion(),
            ])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDemandes::route('/'),
            'view' => ViewDemande::route('/{record}'),
        ];
    }
}
