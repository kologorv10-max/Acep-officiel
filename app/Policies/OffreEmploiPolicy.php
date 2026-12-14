<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\OffreEmploi;
use Illuminate\Auth\Access\HandlesAuthorization;

class OffreEmploiPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:OffreEmploi');
    }

    public function view(AuthUser $authUser, OffreEmploi $offreEmploi): bool
    {
        return $authUser->can('View:OffreEmploi');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:OffreEmploi');
    }

    public function update(AuthUser $authUser, OffreEmploi $offreEmploi): bool
    {
        return $authUser->can('Update:OffreEmploi');
    }

    public function delete(AuthUser $authUser, OffreEmploi $offreEmploi): bool
    {
        return $authUser->can('Delete:OffreEmploi');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:OffreEmploi');
    }

    public function restore(AuthUser $authUser, OffreEmploi $offreEmploi): bool
    {
        return $authUser->can('Restore:OffreEmploi');
    }

    public function forceDelete(AuthUser $authUser, OffreEmploi $offreEmploi): bool
    {
        return $authUser->can('ForceDelete:OffreEmploi');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:OffreEmploi');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:OffreEmploi');
    }

    public function replicate(AuthUser $authUser, OffreEmploi $offreEmploi): bool
    {
        return $authUser->can('Replicate:OffreEmploi');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:OffreEmploi');
    }

}