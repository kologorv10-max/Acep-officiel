<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\QuestionFaq;
use Illuminate\Auth\Access\HandlesAuthorization;

class QuestionFaqPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:QuestionFaq');
    }

    public function view(AuthUser $authUser, QuestionFaq $questionFaq): bool
    {
        return $authUser->can('View:QuestionFaq');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:QuestionFaq');
    }

    public function update(AuthUser $authUser, QuestionFaq $questionFaq): bool
    {
        return $authUser->can('Update:QuestionFaq');
    }

    public function delete(AuthUser $authUser, QuestionFaq $questionFaq): bool
    {
        return $authUser->can('Delete:QuestionFaq');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:QuestionFaq');
    }

    public function restore(AuthUser $authUser, QuestionFaq $questionFaq): bool
    {
        return $authUser->can('Restore:QuestionFaq');
    }

    public function forceDelete(AuthUser $authUser, QuestionFaq $questionFaq): bool
    {
        return $authUser->can('ForceDelete:QuestionFaq');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:QuestionFaq');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:QuestionFaq');
    }

    public function replicate(AuthUser $authUser, QuestionFaq $questionFaq): bool
    {
        return $authUser->can('Replicate:QuestionFaq');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:QuestionFaq');
    }

}