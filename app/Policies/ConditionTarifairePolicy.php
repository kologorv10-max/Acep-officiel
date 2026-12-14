<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ConditionTarifaire;
use Illuminate\Auth\Access\HandlesAuthorization;

class ConditionTarifairePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ConditionTarifaire');
    }

    public function view(AuthUser $authUser, ConditionTarifaire $conditionTarifaire): bool
    {
        return $authUser->can('View:ConditionTarifaire');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ConditionTarifaire');
    }

    public function update(AuthUser $authUser, ConditionTarifaire $conditionTarifaire): bool
    {
        return $authUser->can('Update:ConditionTarifaire');
    }

    public function delete(AuthUser $authUser, ConditionTarifaire $conditionTarifaire): bool
    {
        return $authUser->can('Delete:ConditionTarifaire');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ConditionTarifaire');
    }

    public function restore(AuthUser $authUser, ConditionTarifaire $conditionTarifaire): bool
    {
        return $authUser->can('Restore:ConditionTarifaire');
    }

    public function forceDelete(AuthUser $authUser, ConditionTarifaire $conditionTarifaire): bool
    {
        return $authUser->can('ForceDelete:ConditionTarifaire');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ConditionTarifaire');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ConditionTarifaire');
    }

    public function replicate(AuthUser $authUser, ConditionTarifaire $conditionTarifaire): bool
    {
        return $authUser->can('Replicate:ConditionTarifaire');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ConditionTarifaire');
    }

}