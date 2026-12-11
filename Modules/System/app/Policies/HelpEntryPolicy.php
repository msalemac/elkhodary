<?php

declare(strict_types=1);

namespace Modules\System\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\System\Models\HelpEntry;
use Illuminate\Auth\Access\HandlesAuthorization;

class HelpEntryPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:HelpEntry');
    }

    public function view(AuthUser $authUser, HelpEntry $helpEntry): bool
    {
        return $authUser->can('View:HelpEntry');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:HelpEntry');
    }

    public function update(AuthUser $authUser, HelpEntry $helpEntry): bool
    {
        return $authUser->can('Update:HelpEntry');
    }

    public function delete(AuthUser $authUser, HelpEntry $helpEntry): bool
    {
        return $authUser->can('Delete:HelpEntry');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:HelpEntry');
    }

    public function restore(AuthUser $authUser, HelpEntry $helpEntry): bool
    {
        return $authUser->can('Restore:HelpEntry');
    }

    public function forceDelete(AuthUser $authUser, HelpEntry $helpEntry): bool
    {
        return $authUser->can('ForceDelete:HelpEntry');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:HelpEntry');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:HelpEntry');
    }

    public function replicate(AuthUser $authUser, HelpEntry $helpEntry): bool
    {
        return $authUser->can('Replicate:HelpEntry');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:HelpEntry');
    }

}