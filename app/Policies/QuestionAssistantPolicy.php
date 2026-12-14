<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\QuestionAssistant;
use Illuminate\Auth\Access\HandlesAuthorization;

class QuestionAssistantPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:QuestionAssistant');
    }

    public function view(AuthUser $authUser, QuestionAssistant $questionAssistant): bool
    {
        return $authUser->can('View:QuestionAssistant');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:QuestionAssistant');
    }

    public function update(AuthUser $authUser, QuestionAssistant $questionAssistant): bool
    {
        return $authUser->can('Update:QuestionAssistant');
    }

    public function delete(AuthUser $authUser, QuestionAssistant $questionAssistant): bool
    {
        return $authUser->can('Delete:QuestionAssistant');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:QuestionAssistant');
    }

    public function restore(AuthUser $authUser, QuestionAssistant $questionAssistant): bool
    {
        return $authUser->can('Restore:QuestionAssistant');
    }

    public function forceDelete(AuthUser $authUser, QuestionAssistant $questionAssistant): bool
    {
        return $authUser->can('ForceDelete:QuestionAssistant');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:QuestionAssistant');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:QuestionAssistant');
    }

    public function replicate(AuthUser $authUser, QuestionAssistant $questionAssistant): bool
    {
        return $authUser->can('Replicate:QuestionAssistant');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:QuestionAssistant');
    }

}