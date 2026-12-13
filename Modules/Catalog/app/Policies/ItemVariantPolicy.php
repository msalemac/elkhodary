<?php

declare(strict_types=1);

namespace Modules\Catalog\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Catalog\Models\ItemVariant;
use Illuminate\Auth\Access\HandlesAuthorization;

class ItemVariantPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ItemVariant');
    }

    public function view(AuthUser $authUser, ItemVariant $itemVariant): bool
    {
        return $authUser->can('View:ItemVariant');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ItemVariant');
    }

    public function update(AuthUser $authUser, ItemVariant $itemVariant): bool
    {
        return $authUser->can('Update:ItemVariant');
    }

    public function delete(AuthUser $authUser, ItemVariant $itemVariant): bool
    {
        return $authUser->can('Delete:ItemVariant');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ItemVariant');
    }

    public function restore(AuthUser $authUser, ItemVariant $itemVariant): bool
    {
        return $authUser->can('Restore:ItemVariant');
    }

    public function forceDelete(AuthUser $authUser, ItemVariant $itemVariant): bool
    {
        return $authUser->can('ForceDelete:ItemVariant');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ItemVariant');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ItemVariant');
    }

    public function replicate(AuthUser $authUser, ItemVariant $itemVariant): bool
    {
        return $authUser->can('Replicate:ItemVariant');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ItemVariant');
    }

}