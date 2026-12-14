<?php

namespace App\Support;

use App\Filament\Resources\Candidatures\CandidatureResource;
use App\Filament\Resources\Demandes\DemandeResource;
use App\Models\Candidature;
use App\Models\Demande;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * Notifications du back office (cloche en haut à droite) : arrivée d'un dossier pour le service concerné, dossier
 * attribué à un agent, incident technique (sauvegarde, test de restauration). Elles complètent les e-mails envoyés aux
 * adresses des services (Paramètres du site), sans les remplacer. Aucune donnée personnelle du déposant dans le texte :
 * numéro, type et agence seulement ; le détail s'ouvre dans le dossier, selon les droits de l'agent.
 */
class Alertes
{
    /** Destinataires par type d'alerte (rôles). Le super administrateur ne reçoit que les incidents techniques. */
    public const ROLES = [
        'demande' => ['reclamations'],
        'candidature' => ['rh'],
        'technique' => ['technique', 'super_admin'],
    ];

    /** Comptes actifs ayant l'un des rôles, sauf l'auteur de l'action (il sait déjà ce qu'il vient de faire). */
    public static function destinataires(array $roles): Collection
    {
        return User::query()->where('actif', true)->role($roles)->get()
            ->reject(fn (User $u) => auth()->id() === $u->id);
    }

    public static function nouvelleDemande(Demande $d): void
    {
        self::envoyer(self::ROLES['demande'], Notification::make()
            ->title("Nouvelle demande {$d->numero}")
            ->body(collect([$d->type?->getLabel(), $d->produit, $d->agence?->nom])->filter()->join(' · '))
            ->icon(Heroicon::OutlinedInboxArrowDown)->iconColor('info')
            ->actions([self::ouvrir(DemandeResource::getUrl('view', ['record' => $d], panel: 'admin'))]));
    }

    public static function nouvelleCandidature(Candidature $c): void
    {
        self::envoyer(self::ROLES['candidature'], Notification::make()
            ->title("Nouvelle candidature {$c->numero}")
            ->body($c->offre ? 'Offre : '.$c->offre->titre : 'Candidature spontanée')
            ->icon(Heroicon::OutlinedIdentification)->iconColor('info')
            ->actions([self::ouvrir(CandidatureResource::getUrl('view', ['record' => $c], panel: 'admin'))]));
    }

    /** Dossier attribué : prévient le nouveau responsable, sauf s'il se l'attribue lui-même. */
    public static function attribution(Demande|Candidature $dossier): void
    {
        $agent = $dossier->responsable_id ? User::find($dossier->responsable_id) : null;
        if (! $agent || ! $agent->actif || auth()->id() === $agent->id) {
            return;
        }

        $demande = $dossier instanceof Demande;
        Notification::make()
            ->title(($demande ? 'Demande ' : 'Candidature ').$dossier->numero.' vous est attribuée')
            ->body(auth()->user() ? 'Par '.auth()->user()->name : null)
            ->icon(Heroicon::OutlinedUserPlus)->iconColor('primary')
            ->actions([self::ouvrir(($demande ? DemandeResource::class : CandidatureResource::class)::getUrl('view', ['record' => $dossier], panel: 'admin'))])
            ->sendToDatabase($agent);
    }

    /** Incident technique (sauvegarde, test de restauration) : l'équipe technique est aussi prévenue par e-mail. */
    public static function incident(string $titre, ?string $detail, string $url): void
    {
        self::envoyer(self::ROLES['technique'], Notification::make()
            ->title($titre)
            ->body($detail)
            ->icon(Heroicon::OutlinedExclamationTriangle)->iconColor('danger')
            ->actions([self::ouvrir($url, 'Voir l\'état')]));
    }

    private static function envoyer(array $roles, Notification $notification): void
    {
        $destinataires = self::destinataires($roles);
        if ($destinataires->isNotEmpty()) {
            $notification->sendToDatabase($destinataires);
        }
    }

    private static function ouvrir(string $url, string $libelle = 'Ouvrir le dossier'): Action
    {
        return Action::make('ouvrir')->label($libelle)->url($url)->markAsRead()->button();
    }
}
