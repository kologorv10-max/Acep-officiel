<?php

namespace App\Filament\Resources\Candidatures;

use App\Enums\StatutCandidature;
use App\Filament\Concerns\ChercheTelephone;
use App\Filament\Concerns\LibellesFrancais;
use App\Filament\Resources\Candidatures\Pages\ListCandidatures;
use App\Filament\Resources\Candidatures\Pages\ViewCandidature;
use App\Models\Candidature;
use App\Models\OffreEmploi;
use App\Support\FichiersPrives;
use App\Support\Telephone;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use UnitEnum;

/**
 * Recrutement › Candidatures : candidatures déposées en ligne (offre ouverte ou spontanée), CV et lettre sur le disque
 * privé. Consultation et suivi interne (état, responsable, note) ; supprimées automatiquement 24 mois après le dépôt.
 */
class CandidatureResource extends Resource
{
    use ChercheTelephone;
    use LibellesFrancais;

    protected static ?string $model = Candidature::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'Recrutement';

    protected static ?int $navigationSort = 20;

    protected static ?string $modelLabel = 'candidature';

    protected static ?string $pluralModelLabel = 'candidatures';

    protected static ?string $recordTitleAttribute = 'numero';

    public static function getNavigationBadge(): ?string
    {
        $nombre = Candidature::where('statut', StatutCandidature::Recue)->count();

        return $nombre ? (string) $nombre : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Candidatures reçues, pas encore étudiées';
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['numero', 'nom', 'prenom', 'email', 'telephone'];
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Candidature')->columnSpan(2)->columns(2)->schema([
                TextEntry::make('poste')->label('Poste visé')->state(fn (Candidature $c) => $c->poste())->columnSpanFull()->weight('bold'),
                TextEntry::make('ville')->label('Ville souhaitée')->placeholder('—'),
                TextEntry::make('diplome')->label('Dernier diplôme')->placeholder('—'),
                TextEntry::make('message')->label('Message')->columnSpanFull()->placeholder('—'),
                TextEntry::make('cv')->label('CV')->state(fn (Candidature $c) => FichiersPrives::liens($c->getMedia('cv')))->placeholder('—'),
                TextEntry::make('lettre')->label('Lettre de motivation')->state(fn (Candidature $c) => FichiersPrives::liens($c->getMedia('lettre')))->placeholder('Aucune'),
            ]),
            Section::make('Candidat et suivi')->columnSpan(1)->schema([
                TextEntry::make('numero')->label('Numéro')->copyable()->weight('bold'),
                TextEntry::make('created_at')->label('Déposée le')->dateTime('d/m/Y à H:i'),
                TextEntry::make('statut')->label('État')->badge(),
                TextEntry::make('nom_complet')->label('Nom')->state(fn (Candidature $c) => $c->nomComplet()),
                TextEntry::make('email')->label('E-mail')->copyable(),
                TextEntry::make('telephone')->label('Téléphone')->copyable(),
                TextEntry::make('responsable.name')->label('Responsable')->placeholder('Non attribuée'),
                TextEntry::make('note_interne')->label('Notes internes')->placeholder('—')
                    ->formatStateUsing(fn (string $state) => new HtmlString(nl2br(e($state)))),
                TextEntry::make('consentement_le')->label('Consentement')->dateTime('d/m/Y à H:i'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->defaultPaginationPageOption(25)
            ->recordUrl(fn (Candidature $c) => static::getUrl('view', ['record' => $c]))
            ->columns([
                // Sur téléphone : la candidature en une colonne et son état
                TextColumn::make('candidature')->label('Candidature')->weight('bold')->wrap()->hiddenFrom('md')
                    ->state(fn (Candidature $c) => $c->nomComplet())
                    ->description(fn (Candidature $c) => $c->poste().' · '.$c->created_at->format('d/m')),
                TextColumn::make('numero')->label('Numéro')->searchable()->weight('bold')->visibleFrom('md'),
                TextColumn::make('created_at')->label('Déposée le')->dateTime('d/m/Y H:i')->sortable()->visibleFrom('md'),
                TextColumn::make('nom')->label('Candidat')->searchable(query: fn (Builder $query, string $search) => Telephone::chercher(
                    $query->whereContient('nom', $search)->orWhereContient('prenom', $search)->orWhereContient('email', $search)->orWhereContient('telephone', $search),
                    $search,
                ))
                    ->state(fn (Candidature $c) => $c->nomComplet())->description(fn (Candidature $c) => $c->email)->visibleFrom('md'),
                TextColumn::make('poste')->label('Poste visé')->state(fn (Candidature $c) => $c->poste())->wrap()->visibleFrom('md'),
                TextColumn::make('statut')->label('État')->badge()->sortable(),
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
                SelectFilter::make('statut')->label('État')->options(StatutCandidature::class)->multiple(),
                SelectFilter::make('offre')->label('Poste visé')
                    ->options(fn () => ['spontanee' => 'Candidatures spontanées'] + OffreEmploi::orderByDesc('publie_le')->get()->pluck('titre', 'id')->all())
                // Paramètre nommé $query : Filament y passe la requête de la liste (un autre nom reçoit une requête sans effet)
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        null, '' => $query,
                        'spontanee' => $query->whereNull('offre_emploi_id'),
                        default => $query->where('offre_emploi_id', $data['value']),
                    }),
            ])
            ->recordActions([ViewAction::make()->label('Étudier')->extraAttributes(['class' => 'acep-masque-tel'])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCandidatures::route('/'),
            'view' => ViewCandidature::route('/{record}'),
        ];
    }
}
