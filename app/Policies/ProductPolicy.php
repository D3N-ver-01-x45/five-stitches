<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

/**
 * The Five Stitches team (admin + sellers) manages products, prices and stock.
 */
class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, Product $product): bool
    {
        return $user->isStaff();
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->isStaff();
    }

    public function restore(User $user, Product $product): bool
    {
        return $user->isStaff();
    }
}
