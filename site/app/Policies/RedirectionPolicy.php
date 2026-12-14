<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Redirection;
use Illuminate\Auth\Access\HandlesAuthorization;

class RedirectionPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Redirection');
    }

    public function view(AuthUser $authUser, Redirection $redirection): bool
    {
        return $authUser->can('View:Redirection');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Redirection');
    }

    public function update(AuthUser $authUser, Redirection $redirection): bool
    {
        return $authUser->can('Update:Redirection');
    }

    public function delete(AuthUser $authUser, Redirection $redirection): bool
    {
        return $authUser->can('Delete:Redirection');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Redirection');
    }

    public function restore(AuthUser $authUser, Redirection $redirection): bool
    {
        return $authUser->can('Restore:Redirection');
    }

    public function forceDelete(AuthUser $authUser, Redirection $redirection): bool
    {
        return $authUser->can('ForceDelete:Redirection');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Redirection');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Redirection');
    }

    public function replicate(AuthUser $authUser, Redirection $redirection): bool
    {
        return $authUser->can('Replicate:Redirection');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Redirection');
    }

}