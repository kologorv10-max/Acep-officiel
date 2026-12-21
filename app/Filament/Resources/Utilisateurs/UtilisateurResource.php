<?php

namespace App\Filament\Resources\Utilisateurs;

use App\Filament\Resources\Utilisateurs\Pages\CreateUtilisateur;
use App\Filament\Resources\Utilisateurs\Pages\EditUtilisateur;
use App\Filament\Resources\Utilisateurs\Pages\ListUtilisateurs;
use App\Models\User;
use App\Support\Comptes;
use App\Support\Roles;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use UnitEnum;

/**
 * Comptes du back office (Administration › Utilisateurs, repris du projet Acep-Burkina le 14/12/2026) : création avec
 * invitation par e-mail (la personne choisit son mot de passe), rôles, désactivation, renvoi du lien de mot de passe.
 * Règles contre l'élévation de droits et conditions de suppression : App\Support\Comptes.
 */
class UtilisateurResource extends Resource
{
    use \App\Filament\Concerns\LibellesFrancais;

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'Utilisateurs';

    protected static ?string $modelLabel = 'utilisateur';

    protected static ?string $pluralModelLabel = 'utilisateurs';

    protected static ?string $slug = 'utilisateurs';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        $soiMeme = fn (?User $record) => Comptes::estSoiMeme(auth()->user(), $record);

        $verrouille = fn (?User $record) => ! Comptes::peutChangerAcces(auth()->user(), $record);

        return $schema->columns(3)->components([
            Section::make('Compte')->columnSpan(['default' => 3, 'lg' => 2])->columns(2)->schema([
                TextInput::make('name')->label('Nom et prénom')->required()->maxLength(255),
                TextInput::make('email')->label('Adresse e-mail')->email()->required()->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->disabled($verrouille)
                    ->helperText(fn (?User $record) => $verrouille($record)
                        ? 'Ce compte ouvre des données personnelles : seul un super administrateur change son adresse.'
                        : 'Identifiant de connexion ; l’invitation y est envoyée.'),
                Toggle::make('actif')->label('Compte actif')->default(true)->inline(false)
                    ->disabled($soiMeme)
                    ->helperText(fn (?User $record) => $soiMeme($record)
                        ? 'Vous ne pouvez pas désactiver votre propre compte.'
                        : 'Désactivé : la personne ne peut plus se connecter ; son historique est conservé.'),
            ]),
            Section::make('Rôles')->columnSpan(['default' => 3, 'lg' => 1])->schema([
                CheckboxList::make('roles')
                    ->hiddenLabel()
                    ->relationship('roles', 'name', fn (Builder $query, ?User $record) => $query->whereIn('name', $verrouille($record)
                        ? array_keys(Roles::LIBELLES) : Comptes::rolesAttribuables(auth()->user())))
                    ->getOptionLabelFromRecordUsing(fn (Role $record) => Roles::LIBELLES[$record->name] ?? $record->name)
                    ->descriptions(fn () => Role::whereIn('name', array_keys(Roles::DESCRIPTIONS))->pluck('name', 'id')
                        ->map(fn (string $nom) => Roles::DESCRIPTIONS[$nom])->all())
                    ->required()
                    ->validationMessages(['required' => 'Choisissez au moins un rôle : sans rôle, le compte n’ouvre pas le back office.'])
                    // Les options masquées ne sont pas refusées d'office : contrôle côté serveur (élévation de droits)
                    ->rule(fn () => function (string $attribut, $valeur, Closure $echec) {
                        $permis = Role::whereIn('name', Comptes::rolesAttribuables(auth()->user()))->pluck('id')->map(fn ($id) => (string) $id)->all();
                        if (array_diff(array_map('strval', (array) $valeur), $permis)) {
                            $echec('Vous ne pouvez pas attribuer ce rôle.');
                        }
                    })
                    ->disabled(fn (?User $record) => $soiMeme($record) || $verrouille($record)),
                Text::make(fn (?User $record) => match (true) {
                    $soiMeme($record) => 'Vos propres rôles se modifient par un autre administrateur.',
                    $verrouille($record) => 'Ce compte ouvre des données personnelles : seul un super administrateur modifie ses rôles.',
                    default => 'Chaque rôle ouvre les écrans de son service. Plusieurs rôles peuvent être cochés.'
                        .(auth()->user()?->hasRole(Comptes::SUPER) ? '' : ' Direction générale, Relation client et Ressources humaines : attribués par un super administrateur.'),
                }),
            ]),
            Section::make('Connexion')->columnSpan(['default' => 3, 'lg' => 2])->visibleOn('edit')->schema([
                Text::make(fn (?User $record) => 'Dernière connexion : '.($record?->derniere_connexion_le?->translatedFormat('j F Y à H:i') ?? 'jamais')),
                Text::make(fn (?User $record) => 'Compte créé le '.$record?->created_at?->translatedFormat('j F Y')),
                Text::make(function (?User $record) {
                    $raisons = $record ? Comptes::raisonsDeConserver(auth()->user(), $record) : [];

                    return $raisons
                        ? 'Suppression impossible : '.implode(', ', $raisons).'. Pour retirer l’accès, désactivez le compte.'
                        : 'Ce compte n’a jamais servi : il peut être supprimé.';
                }),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('roles'))
            ->columns([
                // E-mail sous le nom : le tableau tient sur un écran de portable avec ses actions
                TextColumn::make('name')->label('Nom')->sortable()->searchable(['name', 'email'])
                    ->description(fn (User $record) => $record->email),
                TextColumn::make('roles.name')->label('Rôles')->badge()
                    ->formatStateUsing(fn (string $state) => Roles::LIBELLES[$state] ?? $state)
                    ->color(fn (string $state) => $state === Comptes::SUPER ? 'danger' : 'primary'),
                TextColumn::make('actif')->label('État')->badge()
                    ->formatStateUsing(fn (bool $state) => $state ? 'Actif' : 'Désactivé')
                    ->color(fn (bool $state) => $state ? 'success' : 'gray'),
                TextColumn::make('double_auth')->label('Double authentification')->badge()
                    ->state(fn (User $record) => $record->aLaDoubleAuthentification() ? 'Activée' : ($record->doitAvoirLaDoubleAuthentification() ? 'À activer' : 'Non'))
                    ->color(fn (string $state) => match ($state) { 'Activée' => 'success', 'À activer' => 'warning', default => 'gray' }),
                TextColumn::make('derniere_connexion_le')->label('Dernière connexion')->sortable()
                    ->state(fn (User $record) => $record->derniere_connexion_le?->diffForHumans() ?? 'Jamais'),
            ])
            ->filters([
                SelectFilter::make('roles')->label('Rôle')->relationship('roles', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Role $record) => Roles::LIBELLES[$record->name] ?? $record->name),
                TernaryFilter::make('actif')->label('Actif'),
            ])
            ->emptyStateHeading('Aucun utilisateur')
            ->recordActions([
                EditAction::make(),
                // Icône seule dans la liste (le libellé complet ferait déborder le tableau)
                static::actionInviter()->iconButton()->tooltip('Envoyer le lien de mot de passe'),
                static::actionReinitialiserDoubleAuth()->iconButton()->tooltip('Réinitialiser la double authentification'),
                static::actionSupprimer()->iconButton()->tooltip('Supprimer (compte jamais utilisé)'),
            ]);
    }

    /** Renvoi du lien pour choisir son mot de passe (lien expiré, mot de passe oublié). */
    public static function actionInviter(): Action
    {
        return Action::make('inviter')
            ->label('Envoyer le lien de mot de passe')
            ->icon(Heroicon::OutlinedEnvelope)
            ->color('gray')
            ->visible(fn (User $record) => $record->actif && Comptes::peutGerer(auth()->user(), $record))
            ->requiresConfirmation()
            ->modalHeading('Envoyer le lien de mot de passe ?')
            ->modalDescription(fn (User $record) => "Un e-mail sera envoyé à {$record->email} pour choisir un nouveau mot de passe.")
            ->modalSubmitActionLabel('Envoyer')
            ->action(function (User $record) {
                Comptes::inviter($record);
                Notification::make()->success()->title('Lien envoyé à '.$record->email)->send();
            });
    }

    /**
     * Double authentification perdue (téléphone changé ou perdu, codes de secours égarés) : on la retire pour que la
     * personne la réactive à sa prochaine connexion. Jamais sur son propre compte (« Mon profil » le permet).
     */
    public static function actionReinitialiserDoubleAuth(): Action
    {
        return Action::make('reinitialiser_double_auth')
            ->label('Réinitialiser la double authentification')
            ->icon(Heroicon::OutlinedShieldExclamation)
            ->color('warning')
            ->visible(fn (User $record) => $record->aLaDoubleAuthentification() && ! Comptes::estSoiMeme(auth()->user(), $record) && Comptes::peutGerer(auth()->user(), $record))
            ->requiresConfirmation()
            ->modalHeading(fn (User $record) => 'Réinitialiser la double authentification de '.$record->name.' ?')
            ->modalDescription('À faire seulement si la personne a perdu l’accès à son application d’authentification et à ses codes de secours, après avoir vérifié son identité. Elle devra la configurer de nouveau.')
            ->modalSubmitActionLabel('Réinitialiser')
            ->action(function (User $record) {
                $record->saveAppAuthenticationSecret(null);
                $record->saveAppAuthenticationRecoveryCodes(null);
                activity('comptes')->causedBy(auth()->user())->performedOn($record)->event('double_authentification')
                    ->log('Double authentification réinitialisée');
                Notification::make()->success()->title('Double authentification réinitialisée')->send();
            });
    }

    /** Suppression d'un compte qui n'a jamais servi (règles : Comptes::raisonsDeConserver()). */
    public static function actionSupprimer(): DeleteAction
    {
        // Visibilité explicite : dans un tableau, l'action ne consulte que la policy, pas canDelete() de la ressource
        return DeleteAction::make()
            ->visible(fn (User $record) => static::canDelete($record))
            ->modalHeading(fn (User $record) => 'Supprimer le compte de '.$record->name.' ?')
            ->modalDescription('Ce compte n’a jamais servi. La suppression est définitive.')
            ->after(fn (User $record) => DB::table('password_reset_tokens')->where('email', $record->email)->delete());
    }

    public static function canEdit(Model $record): bool
    {
        return parent::canEdit($record) && Comptes::peutGerer(auth()->user(), $record);
    }

    /** Seuls les comptes jamais utilisés se suppriment ; les autres se désactivent (traçabilité). */
    public static function canDelete(Model $record): bool
    {
        return parent::canDelete($record) && Comptes::peutSupprimer(auth()->user(), $record);
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUtilisateurs::route('/'),
            'create' => CreateUtilisateur::route('/create'),
            'edit' => EditUtilisateur::route('/{record}/edit'),
        ];
    }
}
