<?php

declare(strict_types=1);

namespace Modules\Catalog\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Catalog\Models\CarMake;
use Illuminate\Auth\Access\HandlesAuthorization;

class CarMakePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CarMake');
    }

    public function view(AuthUser $authUser, CarMake $carMake): bool
    {
        return $authUser->can('View:CarMake');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CarMake');
    }

    public function update(AuthUser $authUser, CarMake $carMake): bool
    {
        return $authUser->can('Update:CarMake');
    }

    public function delete(AuthUser $authUser, CarMake $carMake): bool
    {
        return $authUser->can('Delete:CarMake');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CarMake');
    }

    public function restore(AuthUser $authUser, CarMake $carMake): bool
    {
        return $authUser->can('Restore:CarMake');
    }

    public function forceDelete(AuthUser $authUser, CarMake $carMake): bool
    {
        return $authUser->can('ForceDelete:CarMake');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CarMake');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CarMake');
    }

    public function replicate(AuthUser $authUser, CarMake $carMake): bool
    {
        return $authUser->can('Replicate:CarMake');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CarMake');
    }

}