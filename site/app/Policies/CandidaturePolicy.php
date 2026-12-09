<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Candidature;
use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Dossiers déposés sur le site (étape 5) : consultation et traitement selon le rôle (permissions Shield). Personne ne
 * crée, ne modifie ni ne supprime un dossier à la main : la suppression est automatique (durée de conservation RGPD).
 */
class CandidaturePolicy
{
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Candidature');
    }

    public function view(AuthUser $authUser, Candidature $dossier): bool
    {
        return $authUser->can('View:Candidature');
    }

    public function update(AuthUser $authUser, Candidature $dossier): bool
    {
        return $authUser->can('Update:Candidature');
    }

    public function create(AuthUser $authUser): bool
    {
        return false;
    }

    public function delete(AuthUser $authUser, Candidature $dossier): bool
    {
        return false;
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return false;
    }
}
