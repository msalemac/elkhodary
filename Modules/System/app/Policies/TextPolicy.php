<?php

declare(strict_types=1);

namespace Modules\System\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\System\Models\Text;
use Illuminate\Auth\Access\HandlesAuthorization;

class TextPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Text');
    }

    public function view(AuthUser $authUser, Text $text): bool
    {
        return $authUser->can('View:Text');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Text');
    }

    public function update(AuthUser $authUser, Text $text): bool
    {
        return $authUser->can('Update:Text');
    }

    public function delete(AuthUser $authUser, Text $text): bool
    {
        return $authUser->can('Delete:Text');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Text');
    }

    public function restore(AuthUser $authUser, Text $text): bool
    {
        return $authUser->can('Restore:Text');
    }

    public function forceDelete(AuthUser $authUser, Text $text): bool
    {
        return $authUser->can('ForceDelete:Text');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Text');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Text');
    }

    public function replicate(AuthUser $authUser, Text $text): bool
    {
        return $authUser->can('Replicate:Text');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Text');
    }

}