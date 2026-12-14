<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Partenaire;
use Illuminate\Auth\Access\HandlesAuthorization;

class PartenairePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Partenaire');
    }

    public function view(AuthUser $authUser, Partenaire $partenaire): bool
    {
        return $authUser->can('View:Partenaire');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Partenaire');
    }

    public function update(AuthUser $authUser, Partenaire $partenaire): bool
    {
        return $authUser->can('Update:Partenaire');
    }

    public function delete(AuthUser $authUser, Partenaire $partenaire): bool
    {
        return $authUser->can('Delete:Partenaire');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Partenaire');
    }

    public function restore(AuthUser $authUser, Partenaire $partenaire): bool
    {
        return $authUser->can('Restore:Partenaire');
    }

    public function forceDelete(AuthUser $authUser, Partenaire $partenaire): bool
    {
        return $authUser->can('ForceDelete:Partenaire');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Partenaire');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Partenaire');
    }

    public function replicate(AuthUser $authUser, Partenaire $partenaire): bool
    {
        return $authUser->can('Replicate:Partenaire');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Partenaire');
    }

}