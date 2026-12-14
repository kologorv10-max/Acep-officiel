<?php

namespace App\Filament\Pages;

use App\Settings\ParametresSite;
use App\Support\CouleursSite;
use App\Support\EnvoiEmails;
use App\Support\TypographieSite;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Réglages › Paramètres du site : coordonnées, horaires, réseaux, application, chiffres clés, couleurs, tailles des textes.
 * Réservé aux rôles super_admin, general et technique ; chaque enregistrement est inscrit au journal (domaine « parametres »).
 */
class ParametresDuSite extends SettingsPage
{
    public const ROLES = ['super_admin', 'general', 'technique'];

    protected static string $settings = ParametresSite::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Réglages';


    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'Paramètres du site';

    protected static ?string $title = 'Paramètres du site';

    protected static ?string $slug = 'parametres';

    /** Valeurs avant enregistrement, pour le journal. */
    private array $avant = [];

    /** Avertissement tant que l'envoi réel des e-mails n'est pas configuré (.env du serveur). */
    public function getSubheading(): ?string
    {
        $problemes = EnvoiEmails::problemes();

        return $problemes ? 'Envoi des e-mails pas encore configuré : '.implode(' ; ', $problemes).'. Les invitations, accusés de réception et alertes ne partent pas.' : null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('email_essai')
                ->label('Envoyer un e-mail d’essai')
                ->icon(Heroicon::OutlinedEnvelope)
                ->color('gray')
                ->modalDescription('Vérifie que le site peut envoyer des e-mails (invitations, accusés de réception, alertes). Regardez aussi les courriers indésirables.')
                ->schema([TextInput::make('adresse')->label('Envoyer à')->email()->required()->default(fn () => auth()->user()?->email)])
                ->modalSubmitActionLabel('Envoyer')
                ->action(function (array $data) {
                    $erreur = EnvoiEmails::essai($data['adresse']);
                    match (true) {
                        $erreur !== null => Notification::make()->title('L’e-mail n’a pas pu partir')->body(str($erreur)->limit(300))->danger()->persistent()->send(),
                        ! EnvoiEmails::pret() => Notification::make()->title('E-mail écrit dans le journal du serveur, pas envoyé')->body(ucfirst(implode(' ; ', EnvoiEmails::problemes())).'.')->warning()->persistent()->send(),
                        default => Notification::make()->title('E-mail d’essai envoyé à '.$data['adresse'])->body('Vérifiez la boîte de réception (et les courriers indésirables).')->success()->send(),
                    };
                }),
        ];
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(self::ROLES);
    }

    public function form(Schema $schema): Schema
    {
        $heureFacultative = fn (string $nom, string $libelle) => TextInput::make($nom)->label($libelle)->nullable()
            ->regex('/^([01]\d|2[0-3]):[0-5]\d$/')->placeholder('07:30')
            ->validationMessages(['regex' => 'Format attendu : HH:MM, par exemple 07:30.', 'required_with' => 'Indiquez l’ouverture et la fermeture du samedi, ou laissez les deux vides.']);
        $heure = fn (string $nom, string $libelle) => $heureFacultative($nom, $libelle)->required();

        return $schema->components([
            Tabs::make('Paramètres')->persistTabInQueryString('onglet')->columnSpanFull()->tabs([
                Tab::make('Coordonnées')->schema([
                    Section::make()->columns(2)->schema([
                        TextInput::make('telephone')->label('Téléphone')->tel()->required()->placeholder('+226 25 41 49 31'),
                        TextInput::make('whatsapp')->label('WhatsApp')->tel()->required()->placeholder('+226 66 12 79 79'),
                        TextInput::make('email_contact')->label('E-mail de contact')->email()->required(),
                        TextInput::make('email_clients')->label('E-mail du service clients')->email()->required(),
                        TextInput::make('adresse_siege')->label('Adresse du siège')->required()->columnSpanFull(),
                    ]),
                    Section::make('Formulaires du site')->columns(2)
                        ->description('Adresses alertées (sans donnée personnelle) à chaque dossier déposé sur le site. Messages de contact : e-mail du service clients ci-dessus. Les dossiers se traitent dans Relation client et Recrutement.')
                        ->schema([
                            TextInput::make('email_demandes')->label('Demandes (être rappelé, crédit, compte)')->email()->required(),
                            TextInput::make('email_recrutement')->label('Candidatures')->email()->required(),
                            TextInput::make('email_reclamations')->label('Réclamations (« Signaler un problème »)')->email()->required()->helperText('Adresse unique du service des plaintes, citée dans la FAQ (jeton {email_reclamations}).'),
                            TextInput::make('email_technique')->label('Équipe technique (alertes de sauvegarde et de surveillance)')->email()->required()->helperText('Prévenue si une sauvegarde de nuit, un test de restauration ou un contrôle de la surveillance du site échoue.'),
                        ]),
                ]),
                Tab::make('Horaires')->schema([
                    Section::make()->columns(3)->schema([
                        TextInput::make('jours_ouverture')->label('Jours d’ouverture')->required()->placeholder('Lundi – vendredi'),
                        $heure('heure_ouverture', 'Ouverture'),
                        $heure('heure_fermeture', 'Fermeture'),
                    ]),
                    Section::make('Samedi')->columns(3)
                        ->description('Laisser les deux heures vides si les agences sont fermées le samedi.')
                        ->schema([
                            $heureFacultative('samedi_ouverture', 'Ouverture le samedi')->requiredWith('samedi_fermeture'),
                            $heureFacultative('samedi_fermeture', 'Fermeture le samedi')->requiredWith('samedi_ouverture'),
                        ]),
                ]),
                Tab::make('Réseaux et application')->schema([
                    Section::make()->columns(2)->description('Laisser vide pour masquer le lien sur le site.')->schema([
                        TextInput::make('facebook')->label('Page Facebook')->url()->nullable(),
                        TextInput::make('linkedin')->label('Page LinkedIn')->url()->nullable(),
                        TextInput::make('application_android')->label('ACEPBF Mobile sur Google Play')->url()->nullable(),
                        TextInput::make('application_ios')->label('ACEPBF Mobile sur l’App Store')->url()->nullable(),
                    ]),
                ]),
                Tab::make('Chiffres clés')->schema([
                    Section::make()->columns(2)
                        ->description('Le nombre de villes est calculé à partir de l’écran Agences ; le nombre d’agences aussi, sauf s’il est saisi ci-dessous.')
                        ->schema([
                            TextInput::make('nombre_agences')->label('Nombre d’agences annoncé')->integer()->nullable()->minValue(1)->maxValue(500)
                                ->helperText('Affiché sur le site (« nos 17 agences ») tant que toutes les agences ne sont pas saisies dans l’écran Agences. Vide = nombre d’agences publiées ('.\App\Models\Agence::query()->publiees()->count().' aujourd’hui).'),
                            TextInput::make('annee_creation')->label('Année de création')->integer()->required()->minValue(1990)->maxValue(2100),
                            TextInput::make('milliards_decaisses')->label('Milliards de FCFA décaissés')->integer()->required()->minValue(0),
                            TextInput::make('entreprises_financees')->label('Entreprises financées')->integer()->required()->minValue(0),
                            TextInput::make('annees_groupe')->label('Années d’expérience du Groupe ACEP')->integer()->required()->minValue(0),
                        ]),
                ]),
                Tab::make('Suivi des demandes')->schema([
                    Section::make()
                        ->description('Le tableau de bord du back office signale les demandes restées à l’état « Reçue » (personne ne les a prises en charge) au-delà de ce délai.')
                        ->schema([
                            TextInput::make('delai_retard_jours')->label('Délai avant qu’une demande soit signalée en retard')
                                ->integer()->required()->minValue(1)->maxValue(30)->suffix('jours')
                                ->helperText('De 1 à 30 jours. Par défaut : 2 jours.'),
                        ]),
                ]),
                Tab::make('Couleurs')->schema([
                    Section::make()->columns(2)
                        ->description('Les deux couleurs du site (boutons, liens, bandeaux, pied de page) et leurs nuances. Le logo et les photos gardent leurs couleurs. Toute couleur est permise ; l’aperçu signale une association peu lisible.')
                        ->headerActions([
                            Action::make('charte')->label('Rétablir les couleurs d’ACEP')->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
                                ->action(function (Set $set) {
                                    $set('couleur_principale', CouleursSite::PRINCIPALE);
                                    $set('couleur_secondaire', CouleursSite::SECONDAIRE);
                                }),
                        ])
                        ->schema([
                            ColorPicker::make('couleur_principale')->label('Couleur principale')->live()
                                ->helperText('Charte ACEP : vert pin '.CouleursSite::PRINCIPALE.'. Fond des boutons et des bandeaux, liens, pied de page (en plus foncé).')
                                ->regex('/^#[0-9a-fA-F]{6}$/')->validationMessages(['regex' => 'Couleur attendue sous la forme #RRGGBB.']),
                            ColorPicker::make('couleur_secondaire')->label('Couleur secondaire')->live()
                                ->helperText('Charte ACEP : turquoise '.CouleursSite::SECONDAIRE.'. Accents, pastilles, boutons secondaires (et sa version pâle en fond).')
                                ->regex('/^#[0-9a-fA-F]{6}$/')->validationMessages(['regex' => 'Couleur attendue sous la forme #RRGGBB.']),
                            // Couleurs libres (demande du 10/12/2026) : une paire peu lisible est signalée dans l'aperçu, plus refusée
                            View::make('filament.parametres.apercu-couleurs')->columnSpanFull()
                                ->viewData(fn (Get $get) => ['couleurs' => [
                                    CouleursSite::normaliser($get('couleur_principale')) ?? CouleursSite::PRINCIPALE,
                                    CouleursSite::normaliser($get('couleur_secondaire')) ?? CouleursSite::SECONDAIRE,
                                ]]),
                        ]),
                ]),
                Tab::make('Tailles des textes')->schema([
                    Section::make()->columns(2)
                        ->description('Agrandir ou réduire les titres et le texte de toutes les pages, en proportion des tailles de la charte : chaque titre garde sa place dans la hiérarchie (un titre de carte reste plus petit qu’un titre de section). S’applique au contenu des pages, des fiches et des actualités, et dans l’éditeur ; l’en-tête et le pied de page ne changent pas. Sur téléphone, un agrandissement est limité à '.TypographieSite::MAX_TELEPHONE.' %.')
                        ->headerActions([
                            Action::make('tailles_charte')->label('Rétablir les tailles d’ACEP')->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
                                ->action(function (Set $set) {
                                    foreach (array_keys(TypographieSite::NIVEAUX) as $reglage) {
                                        $set($reglage, 100);
                                    }
                                }),
                        ])
                        ->schema([
                            ...collect(TypographieSite::NIVEAUX)->map(fn (array $niveau, string $reglage) => Select::make($reglage)->label($niveau[1])
                                ->options(TypographieSite::options($reglage))->required()->selectablePlaceholder(false)->native()->live()
                                ->helperText($niveau[2]))->values()->all(),
                            View::make('filament.parametres.apercu-typographie')->columnSpanFull()
                                ->viewData(fn (Get $get) => ['tailles' => collect(array_keys(TypographieSite::NIVEAUX))
                                    ->mapWithKeys(fn (string $r) => [$r => TypographieSite::aEnregistrer($r, $get($r)) ?? 100])->all()]),
                        ]),
                ]),
            ]),
        ]);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Couleurs vides = charte : affichées telles quelles dans les sélecteurs
        $data['couleur_principale'] = ($data['couleur_principale'] ?? null) ?: CouleursSite::PRINCIPALE;
        $data['couleur_secondaire'] = ($data['couleur_secondaire'] ?? null) ?: CouleursSite::SECONDAIRE;
        // Tailles vides = 100 % (charte)
        foreach (array_keys(TypographieSite::NIVEAUX) as $reglage) {
            $data[$reglage] = TypographieSite::aEnregistrer($reglage, $data[$reglage] ?? null) ?? 100;
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->avant = app(ParametresSite::class)->toArray();
        // Couleurs égales à la charte : enregistrées vides (le site garde alors exactement la charte)
        $data['couleur_principale'] = CouleursSite::aEnregistrer($data['couleur_principale'] ?? null, CouleursSite::PRINCIPALE);
        $data['couleur_secondaire'] = CouleursSite::aEnregistrer($data['couleur_secondaire'] ?? null, CouleursSite::SECONDAIRE);
        // Tailles à 100 % : enregistrées vides (le site garde exactement la charte)
        foreach (array_keys(TypographieSite::NIVEAUX) as $reglage) {
            $data[$reglage] = TypographieSite::aEnregistrer($reglage, $data[$reglage] ?? null);
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $apres = app(ParametresSite::class)->toArray();
        $modifies = array_keys(array_filter($apres, fn ($valeur, $cle) => ($this->avant[$cle] ?? null) != $valeur, ARRAY_FILTER_USE_BOTH));
        if ($modifies === []) {
            return;
        }
        activity('parametres')->causedBy(auth()->user())->event('updated')
            ->withProperties([
                'old' => array_intersect_key($this->avant, array_flip($modifies)),
                'attributes' => array_intersect_key($apres, array_flip($modifies)),
            ])->log('Paramètres du site modifiés');
    }
}
