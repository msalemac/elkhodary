<?php

declare(strict_types=1);

namespace Modules\Catalog\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Catalog\Models\SearchSynonym;
use Illuminate\Auth\Access\HandlesAuthorization;

class SearchSynonymPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:SearchSynonym');
    }

    public function view(AuthUser $authUser, SearchSynonym $searchSynonym): bool
    {
        return $authUser->can('View:SearchSynonym');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:SearchSynonym');
    }

    public function update(AuthUser $authUser, SearchSynonym $searchSynonym): bool
    {
        return $authUser->can('Update:SearchSynonym');
    }

    public function delete(AuthUser $authUser, SearchSynonym $searchSynonym): bool
    {
        return $authUser->can('Delete:SearchSynonym');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:SearchSynonym');
    }

    public function restore(AuthUser $authUser, SearchSynonym $searchSynonym): bool
    {
        return $authUser->can('Restore:SearchSynonym');
    }

    public function forceDelete(AuthUser $authUser, SearchSynonym $searchSynonym): bool
    {
        return $authUser->can('ForceDelete:SearchSynonym');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:SearchSynonym');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:SearchSynonym');
    }

    public function replicate(AuthUser $authUser, SearchSynonym $searchSynonym): bool
    {
        return $authUser->can('Replicate:SearchSynonym');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:SearchSynonym');
    }

}