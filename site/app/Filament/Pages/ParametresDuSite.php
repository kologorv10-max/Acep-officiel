<?php

namespace App\Filament\Pages;

use App\Settings\ParametresSite;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Réglages › Paramètres du site : coordonnées, horaires, réseaux, application, chiffres clés, taux d'exemple.
 * Réservé aux rôles super_admin, general et technique ; chaque enregistrement est inscrit au journal (domaine « parametres »).
 */
class ParametresDuSite extends SettingsPage
{
    public const ROLES = ['super_admin', 'general', 'technique'];

    protected static string $settings = ParametresSite::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Réglages';

    protected static ?string $navigationLabel = 'Paramètres du site';

    protected static ?string $title = 'Paramètres du site';

    protected static ?string $slug = 'parametres';

    /** Valeurs avant enregistrement, pour le journal. */
    private array $avant = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(self::ROLES);
    }

    public function form(Schema $schema): Schema
    {
        $heure = fn (string $nom, string $libelle) => TextInput::make($nom)->label($libelle)->required()
            ->regex('/^([01]\d|2[0-3]):[0-5]\d$/')->placeholder('07:30')
            ->validationMessages(['regex' => 'Format attendu : HH:MM, par exemple 07:30.']);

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
                ]),
                Tab::make('Horaires')->schema([
                    Section::make()->columns(3)->schema([
                        TextInput::make('jours_ouverture')->label('Jours d’ouverture')->required()->placeholder('Lundi – vendredi'),
                        $heure('heure_ouverture', 'Ouverture'),
                        $heure('heure_fermeture', 'Fermeture'),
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
                        ->description('Le nombre d’agences et de villes est calculé à partir de l’écran Agences.')
                        ->schema([
                            TextInput::make('annee_creation')->label('Année de création')->integer()->required()->minValue(1990)->maxValue(2100),
                            TextInput::make('milliards_decaisses')->label('Milliards de FCFA décaissés')->integer()->required()->minValue(0),
                            TextInput::make('entreprises_financees')->label('Entreprises financées')->integer()->required()->minValue(0),
                            TextInput::make('annees_groupe')->label('Années d’expérience du Groupe ACEP')->integer()->required()->minValue(0),
                        ]),
                ]),
                Tab::make('Simulateurs')->schema([
                    Section::make()->schema([
                        TextInput::make('taux_exemple_credit')->label('Taux d’exemple du simulateur de crédit')->suffix('% par mois')
                            ->numeric()->required()->minValue(0)->maxValue(10)->step(0.01)
                            ->helperText('Taux d’exemple, non officiel : le site le présente toujours comme indicatif.'),
                    ]),
                ]),
            ]),
        ]);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->avant = app(ParametresSite::class)->toArray();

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
