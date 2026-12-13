<?php

declare(strict_types=1);

namespace Modules\Fleet\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Fleet\Models\FleetCompany;
use Illuminate\Auth\Access\HandlesAuthorization;

class FleetCompanyPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:FleetCompany');
    }

    public function view(AuthUser $authUser, FleetCompany $fleetCompany): bool
    {
        return $authUser->can('View:FleetCompany');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:FleetCompany');
    }

    public function update(AuthUser $authUser, FleetCompany $fleetCompany): bool
    {
        return $authUser->can('Update:FleetCompany');
    }

    public function delete(AuthUser $authUser, FleetCompany $fleetCompany): bool
    {
        return $authUser->can('Delete:FleetCompany');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:FleetCompany');
    }

    public function restore(AuthUser $authUser, FleetCompany $fleetCompany): bool
    {
        return $authUser->can('Restore:FleetCompany');
    }

    public function forceDelete(AuthUser $authUser, FleetCompany $fleetCompany): bool
    {
        return $authUser->can('ForceDelete:FleetCompany');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:FleetCompany');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:FleetCompany');
    }

    public function replicate(AuthUser $authUser, FleetCompany $fleetCompany): bool
    {
        return $authUser->can('Replicate:FleetCompany');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:FleetCompany');
    }

}