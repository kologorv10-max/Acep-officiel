<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\InvitationBackOffice;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;

/**
 * Règles de gestion des comptes du back office (écran Administration › Utilisateurs, repris du projet Acep-Burkina).
 * Garde-fous contre l'élévation de droits : seul un super administrateur attribue le rôle super_admin
 * ou modifie un compte super administrateur ; personne ne modifie ses propres rôles ni ne se désactive.
 * Suppression réservée aux comptes qui n'ont jamais servi (raisonsDeConserver()) : les autres se désactivent
 * et restent l'auteur de leur historique (contenus, étapes des demandes, journal).
 */
class Comptes
{
    public const SUPER = 'super_admin';

    /** Tables qui gardent l'auteur ou le responsable d'un élément : colonne => raison affichée. */
    private const TRACES = [
        ['demandes', 'responsable_id', 'des demandes lui sont attribuées'],
        ['candidatures', 'responsable_id', 'des candidatures lui sont attribuées'],
        ['demandes_evenements', 'user_id', 'il a fait avancer des demandes'],
        ['pages_site', 'user_id', 'il est l’auteur de contenus'],
        ['articles', 'user_id', 'il est l’auteur de contenus'],
        ['produits', 'user_id', 'il est l’auteur de contenus'],
        ['pages_site_versions', 'user_id', 'il est l’auteur de contenus'],
        ['versions_contenus', 'user_id', 'il est l’auteur de contenus'],
        ['sections_modeles', 'user_id', 'il est l’auteur de contenus'],
    ];

    /** Rôles que l'acteur peut attribuer. */
    public static function rolesAttribuables(?User $acteur): array
    {
        return array_values(array_filter(
            array_keys(Roles::LIBELLES),
            fn (string $role) => $role !== self::SUPER || $acteur?->hasRole(self::SUPER),
        ));
    }

    /** L'acteur peut-il modifier ce compte ? */
    public static function peutGerer(?User $acteur, User $cible): bool
    {
        return $acteur !== null && (! $cible->hasRole(self::SUPER) || $acteur->hasRole(self::SUPER));
    }

    /** Champs de droits (rôles, activation) verrouillés sur son propre compte. */
    public static function estSoiMeme(?User $acteur, ?User $cible): bool
    {
        return $acteur !== null && $cible !== null && $acteur->is($cible);
    }

    /**
     * Pourquoi ce compte ne peut pas être supprimé (liste vide : suppression permise).
     * Seul un compte qui n'a jamais servi (créé par erreur, doublon) se supprime ; les autres se désactivent.
     */
    public static function raisonsDeConserver(?User $acteur, User $cible): array
    {
        if (! $acteur?->hasRole(self::SUPER)) {
            return ['seul un super administrateur supprime un compte'];
        }
        if (self::estSoiMeme($acteur, $cible)) {
            return ['on ne supprime pas son propre compte'];
        }

        $raisons = [];
        if ($cible->derniere_connexion_le !== null) {
            $raisons[] = 'le compte s’est déjà connecté';
        }
        if (DB::table('activity_log')->where('causer_type', $cible->getMorphClass())->where('causer_id', $cible->id)->exists()) {
            $raisons[] = 'il a des actions au journal';
        }
        foreach (self::TRACES as [$table, $colonne, $raison]) {
            if (! in_array($raison, $raisons, true) && Schema::hasTable($table)
                && DB::table($table)->where($colonne, $cible->id)->exists()) {
                $raisons[] = $raison;
            }
        }

        return $raisons;
    }

    public static function peutSupprimer(?User $acteur, User $cible): bool
    {
        return self::raisonsDeConserver($acteur, $cible) === [];
    }

    /** Envoie le lien pour choisir son mot de passe (page de réinitialisation de Filament). */
    public static function inviter(User $compte): void
    {
        $jeton = Password::broker(Filament::getAuthPasswordBroker())->createToken($compte);
        $roles = implode(', ', Roles::libelles($compte->roles()->pluck('name')));

        $compte->notify(new InvitationBackOffice(Filament::getResetPasswordUrl($jeton, $compte), $roles));
    }

    /** Trace dans le journal un changement de rôles (le journal du modèle ne voit pas la table pivot). */
    public static function journaliserRoles(User $compte, array $avant): void
    {
        $apres = $compte->roles()->pluck('name')->sort()->values()->all();
        sort($avant);
        if ($avant === $apres) {
            return;
        }

        activity('comptes')
            ->performedOn($compte)
            ->event('roles')
            ->withProperties(['old' => ['roles' => $avant], 'attributes' => ['roles' => $apres]])
            ->log('Rôles modifiés');
    }
}
