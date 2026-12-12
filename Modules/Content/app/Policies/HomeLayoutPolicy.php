<?php

declare(strict_types=1);

namespace Modules\Content\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Content\Models\HomeLayout;
use Illuminate\Auth\Access\HandlesAuthorization;

class HomeLayoutPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:HomeLayout');
    }

    public function view(AuthUser $authUser, HomeLayout $homeLayout): bool
    {
        return $authUser->can('View:HomeLayout');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:HomeLayout');
    }

    public function update(AuthUser $authUser, HomeLayout $homeLayout): bool
    {
        return $authUser->can('Update:HomeLayout');
    }

    public function delete(AuthUser $authUser, HomeLayout $homeLayout): bool
    {
        return $authUser->can('Delete:HomeLayout');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:HomeLayout');
    }

    public function restore(AuthUser $authUser, HomeLayout $homeLayout): bool
    {
        return $authUser->can('Restore:HomeLayout');
    }

    public function forceDelete(AuthUser $authUser, HomeLayout $homeLayout): bool
    {
        return $authUser->can('ForceDelete:HomeLayout');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:HomeLayout');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:HomeLayout');
    }

    public function replicate(AuthUser $authUser, HomeLayout $homeLayout): bool
    {
        return $authUser->can('Replicate:HomeLayout');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:HomeLayout');
    }

}