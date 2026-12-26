<?php

declare(strict_types=1);

namespace Modules\System\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\System\Models\CustomIcon;

class CustomIconPolicy
{
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CustomIcon');
    }

    public function view(AuthUser $authUser, CustomIcon $icon): bool
    {
        return $authUser->can('View:CustomIcon');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CustomIcon');
    }

    public function update(AuthUser $authUser, CustomIcon $icon): bool
    {
        return $authUser->can('Update:CustomIcon');
    }

    public function delete(AuthUser $authUser, CustomIcon $icon): bool
    {
        return $authUser->can('Delete:CustomIcon');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CustomIcon');
    }
}
