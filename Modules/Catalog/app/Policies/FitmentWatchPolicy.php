<?php

declare(strict_types=1);

namespace Modules\Catalog\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Catalog\Models\FitmentWatch;
use Illuminate\Auth\Access\HandlesAuthorization;

class FitmentWatchPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:FitmentWatch');
    }

    public function view(AuthUser $authUser, FitmentWatch $fitmentWatch): bool
    {
        return $authUser->can('View:FitmentWatch');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:FitmentWatch');
    }

    public function update(AuthUser $authUser, FitmentWatch $fitmentWatch): bool
    {
        return $authUser->can('Update:FitmentWatch');
    }

    public function delete(AuthUser $authUser, FitmentWatch $fitmentWatch): bool
    {
        return $authUser->can('Delete:FitmentWatch');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:FitmentWatch');
    }

    public function restore(AuthUser $authUser, FitmentWatch $fitmentWatch): bool
    {
        return $authUser->can('Restore:FitmentWatch');
    }

    public function forceDelete(AuthUser $authUser, FitmentWatch $fitmentWatch): bool
    {
        return $authUser->can('ForceDelete:FitmentWatch');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:FitmentWatch');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:FitmentWatch');
    }

    public function replicate(AuthUser $authUser, FitmentWatch $fitmentWatch): bool
    {
        return $authUser->can('Replicate:FitmentWatch');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:FitmentWatch');
    }

}