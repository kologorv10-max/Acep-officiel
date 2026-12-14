<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PageSite;
use Illuminate\Auth\Access\HandlesAuthorization;

class PageSitePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PageSite');
    }

    public function view(AuthUser $authUser, PageSite $pageSite): bool
    {
        return $authUser->can('View:PageSite');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PageSite');
    }

    public function update(AuthUser $authUser, PageSite $pageSite): bool
    {
        return $authUser->can('Update:PageSite');
    }

    public function delete(AuthUser $authUser, PageSite $pageSite): bool
    {
        return $authUser->can('Delete:PageSite');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PageSite');
    }

    public function restore(AuthUser $authUser, PageSite $pageSite): bool
    {
        return $authUser->can('Restore:PageSite');
    }

    public function forceDelete(AuthUser $authUser, PageSite $pageSite): bool
    {
        return $authUser->can('ForceDelete:PageSite');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PageSite');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PageSite');
    }

    public function replicate(AuthUser $authUser, PageSite $pageSite): bool
    {
        return $authUser->can('Replicate:PageSite');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PageSite');
    }

}