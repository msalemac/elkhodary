<?php

declare(strict_types=1);

namespace Modules\TradeIn\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\TradeIn\Models\TradeIn;
use Illuminate\Auth\Access\HandlesAuthorization;

class TradeInPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:TradeIn');
    }

    public function view(AuthUser $authUser, TradeIn $tradeIn): bool
    {
        return $authUser->can('View:TradeIn');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:TradeIn');
    }

    public function update(AuthUser $authUser, TradeIn $tradeIn): bool
    {
        return $authUser->can('Update:TradeIn');
    }

    public function delete(AuthUser $authUser, TradeIn $tradeIn): bool
    {
        return $authUser->can('Delete:TradeIn');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:TradeIn');
    }

    public function restore(AuthUser $authUser, TradeIn $tradeIn): bool
    {
        return $authUser->can('Restore:TradeIn');
    }

    public function forceDelete(AuthUser $authUser, TradeIn $tradeIn): bool
    {
        return $authUser->can('ForceDelete:TradeIn');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:TradeIn');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:TradeIn');
    }

    public function replicate(AuthUser $authUser, TradeIn $tradeIn): bool
    {
        return $authUser->can('Replicate:TradeIn');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:TradeIn');
    }

}