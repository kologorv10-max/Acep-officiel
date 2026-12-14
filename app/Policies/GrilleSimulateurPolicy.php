<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\GrilleSimulateur;
use Illuminate\Auth\Access\HandlesAuthorization;

class GrilleSimulateurPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:GrilleSimulateur');
    }

    public function view(AuthUser $authUser, GrilleSimulateur $grille): bool
    {
        return $authUser->can('View:GrilleSimulateur');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:GrilleSimulateur');
    }

    public function update(AuthUser $authUser, GrilleSimulateur $grille): bool
    {
        // Une grille remplacée reste telle quelle (historique des taux appliqués)
        return $authUser->can('Update:GrilleSimulateur') && $grille->etat() !== 'Remplacée';
    }

    public function delete(AuthUser $authUser, GrilleSimulateur $grille): bool
    {
        // Seule une grille à venir se supprime : une grille appliquée sur le site fait partie de l'historique
        return $authUser->can('Delete:GrilleSimulateur') && $grille->date_effet->isFuture();
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:GrilleSimulateur');
    }

    public function restore(AuthUser $authUser, GrilleSimulateur $grille): bool
    {
        return $authUser->can('Restore:GrilleSimulateur');
    }

    public function forceDelete(AuthUser $authUser, GrilleSimulateur $grille): bool
    {
        return $authUser->can('ForceDelete:GrilleSimulateur');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:GrilleSimulateur');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:GrilleSimulateur');
    }

    public function replicate(AuthUser $authUser, GrilleSimulateur $grille): bool
    {
        return $authUser->can('Replicate:GrilleSimulateur');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:GrilleSimulateur');
    }

}