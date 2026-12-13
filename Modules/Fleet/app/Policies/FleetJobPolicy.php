<?php

declare(strict_types=1);

namespace Modules\Fleet\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Fleet\Models\FleetJob;
use Illuminate\Auth\Access\HandlesAuthorization;

class FleetJobPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:FleetJob');
    }

    public function view(AuthUser $authUser, FleetJob $fleetJob): bool
    {
        return $authUser->can('View:FleetJob');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:FleetJob');
    }

    public function update(AuthUser $authUser, FleetJob $fleetJob): bool
    {
        return $authUser->can('Update:FleetJob');
    }

    public function delete(AuthUser $authUser, FleetJob $fleetJob): bool
    {
        return $authUser->can('Delete:FleetJob');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:FleetJob');
    }

    public function restore(AuthUser $authUser, FleetJob $fleetJob): bool
    {
        return $authUser->can('Restore:FleetJob');
    }

    public function forceDelete(AuthUser $authUser, FleetJob $fleetJob): bool
    {
        return $authUser->can('ForceDelete:FleetJob');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:FleetJob');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:FleetJob');
    }

    public function replicate(AuthUser $authUser, FleetJob $fleetJob): bool
    {
        return $authUser->can('Replicate:FleetJob');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:FleetJob');
    }

}