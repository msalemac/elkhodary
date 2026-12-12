<?php

declare(strict_types=1);

namespace Modules\Catalog\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Catalog\Models\NotifyRequest;
use Illuminate\Auth\Access\HandlesAuthorization;

class NotifyRequestPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:NotifyRequest');
    }

    public function view(AuthUser $authUser, NotifyRequest $notifyRequest): bool
    {
        return $authUser->can('View:NotifyRequest');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:NotifyRequest');
    }

    public function update(AuthUser $authUser, NotifyRequest $notifyRequest): bool
    {
        return $authUser->can('Update:NotifyRequest');
    }

    public function delete(AuthUser $authUser, NotifyRequest $notifyRequest): bool
    {
        return $authUser->can('Delete:NotifyRequest');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:NotifyRequest');
    }

    public function restore(AuthUser $authUser, NotifyRequest $notifyRequest): bool
    {
        return $authUser->can('Restore:NotifyRequest');
    }

    public function forceDelete(AuthUser $authUser, NotifyRequest $notifyRequest): bool
    {
        return $authUser->can('ForceDelete:NotifyRequest');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:NotifyRequest');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:NotifyRequest');
    }

    public function replicate(AuthUser $authUser, NotifyRequest $notifyRequest): bool
    {
        return $authUser->can('Replicate:NotifyRequest');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:NotifyRequest');
    }

}