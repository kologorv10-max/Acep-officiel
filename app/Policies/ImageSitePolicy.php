<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ImageSite;
use Illuminate\Auth\Access\HandlesAuthorization;

class ImageSitePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ImageSite');
    }

    public function view(AuthUser $authUser, ImageSite $imageSite): bool
    {
        return $authUser->can('View:ImageSite');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ImageSite');
    }

    public function update(AuthUser $authUser, ImageSite $imageSite): bool
    {
        return $authUser->can('Update:ImageSite');
    }

    public function delete(AuthUser $authUser, ImageSite $imageSite): bool
    {
        return $authUser->can('Delete:ImageSite');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ImageSite');
    }

    public function restore(AuthUser $authUser, ImageSite $imageSite): bool
    {
        return $authUser->can('Restore:ImageSite');
    }

    public function forceDelete(AuthUser $authUser, ImageSite $imageSite): bool
    {
        return $authUser->can('ForceDelete:ImageSite');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ImageSite');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ImageSite');
    }

    public function replicate(AuthUser $authUser, ImageSite $imageSite): bool
    {
        return $authUser->can('Replicate:ImageSite');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ImageSite');
    }

}