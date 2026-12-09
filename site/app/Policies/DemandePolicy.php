<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Demande;
use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Dossiers déposés sur le site (étape 5) : consultation et traitement selon le rôle (permissions Shield). Personne ne
 * crée, ne modifie ni ne supprime un dossier à la main : la suppression est automatique (durée de conservation RGPD).
 */
class DemandePolicy
{
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Demande');
    }

    public function view(AuthUser $authUser, Demande $dossier): bool
    {
        return $authUser->can('View:Demande');
    }

    public function update(AuthUser $authUser, Demande $dossier): bool
    {
        return $authUser->can('Update:Demande');
    }

    public function create(AuthUser $authUser): bool
    {
        return false;
    }

    public function delete(AuthUser $authUser, Demande $dossier): bool
    {
        return false;
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return false;
    }
}
