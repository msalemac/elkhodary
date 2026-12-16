<?php

declare(strict_types=1);

namespace Modules\Visits\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Visits\Models\CustomerCar;
use Illuminate\Auth\Access\HandlesAuthorization;

class CustomerCarPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CustomerCar');
    }

    public function view(AuthUser $authUser, CustomerCar $customerCar): bool
    {
        return $authUser->can('View:CustomerCar');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CustomerCar');
    }

    public function update(AuthUser $authUser, CustomerCar $customerCar): bool
    {
        return $authUser->can('Update:CustomerCar');
    }

    public function delete(AuthUser $authUser, CustomerCar $customerCar): bool
    {
        return $authUser->can('Delete:CustomerCar');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CustomerCar');
    }

    public function restore(AuthUser $authUser, CustomerCar $customerCar): bool
    {
        return $authUser->can('Restore:CustomerCar');
    }

    public function forceDelete(AuthUser $authUser, CustomerCar $customerCar): bool
    {
        return $authUser->can('ForceDelete:CustomerCar');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CustomerCar');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CustomerCar');
    }

    public function replicate(AuthUser $authUser, CustomerCar $customerCar): bool
    {
        return $authUser->can('Replicate:CustomerCar');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CustomerCar');
    }

}