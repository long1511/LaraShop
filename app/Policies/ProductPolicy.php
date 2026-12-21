<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, Product $product): bool
    {
        return $user->isStaff();
    }

    /** Deleting is destructive, so only admins may do it (staff can deactivate instead). */
    public function delete(User $user, Product $product): bool
    {
        return $user->isAdmin();
    }
}
