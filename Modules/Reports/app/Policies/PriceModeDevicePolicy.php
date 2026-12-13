<?php

declare(strict_types=1);

namespace Modules\Reports\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Reports\Models\PriceModeDevice;
use Illuminate\Auth\Access\HandlesAuthorization;

class PriceModeDevicePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PriceModeDevice');
    }

    public function view(AuthUser $authUser, PriceModeDevice $priceModeDevice): bool
    {
        return $authUser->can('View:PriceModeDevice');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PriceModeDevice');
    }

    public function update(AuthUser $authUser, PriceModeDevice $priceModeDevice): bool
    {
        return $authUser->can('Update:PriceModeDevice');
    }

    public function delete(AuthUser $authUser, PriceModeDevice $priceModeDevice): bool
    {
        return $authUser->can('Delete:PriceModeDevice');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PriceModeDevice');
    }

    public function restore(AuthUser $authUser, PriceModeDevice $priceModeDevice): bool
    {
        return $authUser->can('Restore:PriceModeDevice');
    }

    public function forceDelete(AuthUser $authUser, PriceModeDevice $priceModeDevice): bool
    {
        return $authUser->can('ForceDelete:PriceModeDevice');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PriceModeDevice');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PriceModeDevice');
    }

    public function replicate(AuthUser $authUser, PriceModeDevice $priceModeDevice): bool
    {
        return $authUser->can('Replicate:PriceModeDevice');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PriceModeDevice');
    }

}