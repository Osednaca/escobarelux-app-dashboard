<?php

namespace App\Policies;

use App\Auth\CoreUser;

final class DashboardAccessPolicy
{
    public function view(CoreUser $user): bool
    {
        return $user->role === 'admin';
    }
}
