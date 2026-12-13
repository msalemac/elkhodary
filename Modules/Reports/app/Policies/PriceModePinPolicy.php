<?php

declare(strict_types=1);

namespace Modules\Reports\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Reports\Models\PriceModePin;
use Illuminate\Auth\Access\HandlesAuthorization;

class PriceModePinPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PriceModePin');
    }

    public function view(AuthUser $authUser, PriceModePin $priceModePin): bool
    {
        return $authUser->can('View:PriceModePin');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PriceModePin');
    }

    public function update(AuthUser $authUser, PriceModePin $priceModePin): bool
    {
        return $authUser->can('Update:PriceModePin');
    }

    public function delete(AuthUser $authUser, PriceModePin $priceModePin): bool
    {
        return $authUser->can('Delete:PriceModePin');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PriceModePin');
    }

    public function restore(AuthUser $authUser, PriceModePin $priceModePin): bool
    {
        return $authUser->can('Restore:PriceModePin');
    }

    public function forceDelete(AuthUser $authUser, PriceModePin $priceModePin): bool
    {
        return $authUser->can('ForceDelete:PriceModePin');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PriceModePin');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PriceModePin');
    }

    public function replicate(AuthUser $authUser, PriceModePin $priceModePin): bool
    {
        return $authUser->can('Replicate:PriceModePin');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PriceModePin');
    }

}