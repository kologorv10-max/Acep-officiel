<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Agence;
use Illuminate\Auth\Access\HandlesAuthorization;

class AgencePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Agence');
    }

    public function view(AuthUser $authUser, Agence $agence): bool
    {
        return $authUser->can('View:Agence');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Agence');
    }

    public function update(AuthUser $authUser, Agence $agence): bool
    {
        return $authUser->can('Update:Agence');
    }

    public function delete(AuthUser $authUser, Agence $agence): bool
    {
        return $authUser->can('Delete:Agence');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Agence');
    }

    public function restore(AuthUser $authUser, Agence $agence): bool
    {
        return $authUser->can('Restore:Agence');
    }

    public function forceDelete(AuthUser $authUser, Agence $agence): bool
    {
        return $authUser->can('ForceDelete:Agence');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Agence');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Agence');
    }

    public function replicate(AuthUser $authUser, Agence $agence): bool
    {
        return $authUser->can('Replicate:Agence');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Agence');
    }

}