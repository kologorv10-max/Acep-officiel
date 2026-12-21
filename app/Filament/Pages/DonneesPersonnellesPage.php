<?php

namespace App\Filament\Pages;

use App\Support\DonneesPersonnelles;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Exercice des droits : recherche des dossiers d'une personne, export (droit d'accès) et effacement.
 * Vérifier l'identité du demandeur avant tout export ou effacement.
 */
class DonneesPersonnellesPage extends Page
{
    public const ROLES = ['super_admin', 'general'];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 50;

    protected static ?string $navigationLabel = 'Données personnelles';

    protected static ?string $title = 'Données personnelles d\'une personne';

    protected static ?string $slug = 'donnees-personnelles';

    protected string $view = 'filament.pages.donnees-personnelles';

    public ?string $email = null;

    public ?string $telephone = null;

    /** Recherche lancée (les résultats sont recalculés à chaque affichage : rien n'est gardé en session). */
    public bool $recherche = false;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(self::ROLES);
    }

    public function rechercher(): void
    {
        $this->validate([
            'email' => ['nullable', 'email', 'required_without:telephone'],
            'telephone' => ['nullable', 'string', 'max:30', 'required_without:email', 'regex:/(\D*\d){8}/'],
        ], ['telephone.regex' => 'Le téléphone doit compter au moins 8 chiffres.', 'email.required_without' => 'Indiquez une adresse e-mail ou un téléphone.', 'telephone.required_without' => 'Indiquez une adresse e-mail ou un téléphone.'], ['email' => 'adresse électronique', 'telephone' => 'téléphone']);
        $this->recherche = true;
    }

    public function resultats(): ?array
    {
        return $this->recherche ? DonneesPersonnelles::rechercher($this->email, $this->telephone) : null;
    }

    protected function getHeaderActions(): array
    {
        $visible = fn () => $this->recherche && DonneesPersonnelles::nombre($this->resultats()) > 0;

        return [
            Action::make('exporter')
                ->label('Exporter les données (JSON)')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->visible($visible)
                ->action(fn () => response()->streamDownload(
                    fn () => print (json_encode(DonneesPersonnelles::exporter($this->resultats()), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
                    'donnees-personnelles-'.now()->format('Y-m-d-His').'.json',
                    ['Content-Type' => 'application/json; charset=UTF-8'],
                )),
            Action::make('effacer')
                ->label('Effacer les données')
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->visible(fn () => $visible() && collect(DonneesPersonnelles::EFFACABLES)->sum(fn ($t) => $this->resultats()[$t]->count()) > 0)
                ->requiresConfirmation()
                ->modalHeading('Effacer les données de cette personne ?')
                ->modalDescription('Les demandes, contacts et candidatures (avec pièces jointes, CV et historique) sont supprimés définitivement. Les signalements sont conservés (durée réglementaire). Identité du demandeur vérifiée ?')
                ->modalSubmitActionLabel('Effacer définitivement')
                ->action(function () {
                    $bilan = DonneesPersonnelles::effacer($this->resultats());
                    Notification::make()
                        ->title($bilan['effaces'].' dossier(s) effacé(s)')
                        ->body($bilan['conserves'] ? $bilan['conserves'].' signalement(s) conservé(s) : durée fixée par la réglementation.' : null)
                        ->success()->send();
                }),
        ];
    }
}
