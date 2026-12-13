<?php

declare(strict_types=1);

namespace Modules\Catalog\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Catalog\Models\CarSuggestion;
use Illuminate\Auth\Access\HandlesAuthorization;

class CarSuggestionPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CarSuggestion');
    }

    public function view(AuthUser $authUser, CarSuggestion $carSuggestion): bool
    {
        return $authUser->can('View:CarSuggestion');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CarSuggestion');
    }

    public function update(AuthUser $authUser, CarSuggestion $carSuggestion): bool
    {
        return $authUser->can('Update:CarSuggestion');
    }

    public function delete(AuthUser $authUser, CarSuggestion $carSuggestion): bool
    {
        return $authUser->can('Delete:CarSuggestion');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CarSuggestion');
    }

    public function restore(AuthUser $authUser, CarSuggestion $carSuggestion): bool
    {
        return $authUser->can('Restore:CarSuggestion');
    }

    public function forceDelete(AuthUser $authUser, CarSuggestion $carSuggestion): bool
    {
        return $authUser->can('ForceDelete:CarSuggestion');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CarSuggestion');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CarSuggestion');
    }

    public function replicate(AuthUser $authUser, CarSuggestion $carSuggestion): bool
    {
        return $authUser->can('Replicate:CarSuggestion');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CarSuggestion');
    }

}