<?php

namespace App\Filament\Resources\Redirections;

use App\Filament\Resources\Redirections\Pages\CreateRedirection;
use App\Filament\Resources\Redirections\Pages\EditRedirection;
use App\Filament\Resources\Redirections\Pages\ListRedirections;
use App\Models\Redirection;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

/**
 * Redirections : table de correspondance des adresses de acep-bf.com et des adresses modifiées du site, appliquées
 * avant le routage (App\Http\Middleware\AppliquerRedirections). Repris du projet Acep-Burkina le 14/12/2026.
 */
class RedirectionResource extends Resource
{
    use \App\Filament\Concerns\LibellesFrancais;

    protected static ?string $model = Redirection::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnRight;

    protected static string|UnitEnum|null $navigationGroup = 'Réglages';

    protected static ?int $navigationSort = 20;

    protected static ?string $navigationLabel = 'Redirections';

    protected static ?string $modelLabel = 'redirection';

    protected static ?string $pluralModelLabel = 'redirections';

    protected static ?string $slug = 'redirections';

    protected static ?string $recordTitleAttribute = 'source';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Règle')->columnSpan(2)->columns(2)->schema([
                TextInput::make('source')
                    ->label('Ancienne adresse')
                    ->required()
                    ->maxLength(500)
                    ->placeholder('/nos-produits/credits')
                    ->helperText('Chemin seul, sans le domaine. Terminé par * : toutes les adresses qui commencent ainsi (/produit/*).')
                    ->dehydrateStateUsing(fn (?string $state) => Redirection::normaliser((string) $state, joker: true))
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, ?string $state) => $rule->where('source', Redirection::normaliser((string) $state, joker: true)))
                    ->rule(fn () => function (string $attribut, $valeur, Closure $echec) {
                        if (preg_match('#^/?(admin|livewire|build|storage)(/|$)#i', ltrim((string) $valeur))) {
                            $echec('Le back office et les fichiers techniques ne peuvent pas être redirigés.');
                        }
                    }),
                TextInput::make('destination')
                    ->label('Nouvelle adresse')
                    ->required()
                    ->maxLength(500)
                    ->placeholder('/produits ou https://…')
                    ->helperText('Chemin du site (ancre permise : /qui-sommes-nous#valeurs) ou adresse complète.')
                    ->rule('regex:#^(/|https?://)#'),
                Select::make('code')->label('Type')->options(Redirection::CODES)->default(301)->required()->native(false),
                Toggle::make('actif')->label('Active')->default(true)->inline(false),
                TextInput::make('note')->label('Note interne')->maxLength(255)->columnSpanFull(),
            ]),
            Section::make('À savoir')->columnSpan(1)->schema([
                Text::make('301 : redirection définitive, qui transmet à la nouvelle page la place acquise dans Google. À utiliser pour toute ancienne adresse de acep-bf.com.'),
                Text::make('410 : page supprimée sans remplaçant (Google la retire de ses résultats).'),
                Text::make('Une règle exacte l\'emporte sur une règle à étoile ; entre deux règles à étoile, la plus précise l\'emporte.'),
                Text::make('Une règle s\'applique avant les pages du site : ne pas saisir l\'adresse d\'une page existante.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('source')
            ->columns([
                TextColumn::make('source')->label('Ancienne adresse')->searchable()->sortable()->wrap(),
                TextColumn::make('destination')->label('Nouvelle adresse')->searchable()->wrap(),
                TextColumn::make('code')->label('Type')->badge()->color(fn (int $state) => $state === 301 ? 'success' : 'warning'),
                TextColumn::make('actif')->label('État')->badge()
                    ->formatStateUsing(fn (bool $state) => $state ? 'Active' : 'Inactive')
                    ->color(fn (bool $state) => $state ? 'success' : 'gray'),
                TextColumn::make('visites')->label('Visites')->numeric()->sortable(),
                TextColumn::make('derniere_visite_le')->label('Dernière visite')->sortable()
                    ->state(fn (Redirection $record) => $record->derniere_visite_le?->diffForHumans() ?? '—'),
            ])
            ->filters([
                TernaryFilter::make('actif')->label('Active'),
                TernaryFilter::make('visitee')
                    ->label('Déjà visitée')
                    ->queries(true: fn ($q) => $q->where('visites', '>', 0), false: fn ($q) => $q->where('visites', 0)),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRedirections::route('/'),
            'create' => CreateRedirection::route('/create'),
            'edit' => EditRedirection::route('/{record}/edit'),
        ];
    }
}
