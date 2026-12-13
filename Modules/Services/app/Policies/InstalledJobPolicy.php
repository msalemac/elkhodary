<?php

declare(strict_types=1);

namespace Modules\Services\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Services\Models\InstalledJob;
use Illuminate\Auth\Access\HandlesAuthorization;

class InstalledJobPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:InstalledJob');
    }

    public function view(AuthUser $authUser, InstalledJob $installedJob): bool
    {
        return $authUser->can('View:InstalledJob');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:InstalledJob');
    }

    public function update(AuthUser $authUser, InstalledJob $installedJob): bool
    {
        return $authUser->can('Update:InstalledJob');
    }

    public function delete(AuthUser $authUser, InstalledJob $installedJob): bool
    {
        return $authUser->can('Delete:InstalledJob');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:InstalledJob');
    }

    public function restore(AuthUser $authUser, InstalledJob $installedJob): bool
    {
        return $authUser->can('Restore:InstalledJob');
    }

    public function forceDelete(AuthUser $authUser, InstalledJob $installedJob): bool
    {
        return $authUser->can('ForceDelete:InstalledJob');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:InstalledJob');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:InstalledJob');
    }

    public function replicate(AuthUser $authUser, InstalledJob $installedJob): bool
    {
        return $authUser->can('Replicate:InstalledJob');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:InstalledJob');
    }

}