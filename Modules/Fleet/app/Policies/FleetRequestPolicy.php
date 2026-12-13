<?php

declare(strict_types=1);

namespace Modules\Fleet\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Fleet\Models\FleetRequest;
use Illuminate\Auth\Access\HandlesAuthorization;

class FleetRequestPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:FleetRequest');
    }

    public function view(AuthUser $authUser, FleetRequest $fleetRequest): bool
    {
        return $authUser->can('View:FleetRequest');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:FleetRequest');
    }

    public function update(AuthUser $authUser, FleetRequest $fleetRequest): bool
    {
        return $authUser->can('Update:FleetRequest');
    }

    public function delete(AuthUser $authUser, FleetRequest $fleetRequest): bool
    {
        return $authUser->can('Delete:FleetRequest');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:FleetRequest');
    }

    public function restore(AuthUser $authUser, FleetRequest $fleetRequest): bool
    {
        return $authUser->can('Restore:FleetRequest');
    }

    public function forceDelete(AuthUser $authUser, FleetRequest $fleetRequest): bool
    {
        return $authUser->can('ForceDelete:FleetRequest');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:FleetRequest');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:FleetRequest');
    }

    public function replicate(AuthUser $authUser, FleetRequest $fleetRequest): bool
    {
        return $authUser->can('Replicate:FleetRequest');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:FleetRequest');
    }

}