<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\SectionModele;
use Illuminate\Auth\Access\HandlesAuthorization;

class SectionModelePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:SectionModele');
    }

    public function view(AuthUser $authUser, SectionModele $sectionModele): bool
    {
        return $authUser->can('View:SectionModele');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:SectionModele');
    }

    public function update(AuthUser $authUser, SectionModele $sectionModele): bool
    {
        return $authUser->can('Update:SectionModele');
    }

    public function delete(AuthUser $authUser, SectionModele $sectionModele): bool
    {
        return $authUser->can('Delete:SectionModele');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:SectionModele');
    }

    public function restore(AuthUser $authUser, SectionModele $sectionModele): bool
    {
        return $authUser->can('Restore:SectionModele');
    }

    public function forceDelete(AuthUser $authUser, SectionModele $sectionModele): bool
    {
        return $authUser->can('ForceDelete:SectionModele');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:SectionModele');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:SectionModele');
    }

    public function replicate(AuthUser $authUser, SectionModele $sectionModele): bool
    {
        return $authUser->can('Replicate:SectionModele');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:SectionModele');
    }

}