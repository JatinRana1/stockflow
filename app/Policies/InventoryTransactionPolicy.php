<?php

namespace App\Policies;

use App\Models\InventoryTransaction;
use App\Models\User;

class InventoryTransactionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function viewSales(User $user): bool
    {
        return $user->is_active && in_array($user->role, ['admin', 'staff'], true);
    }

    public function createSale(User $user): bool
    {
        return $this->viewSales($user);
    }

    public function viewSale(User $user, InventoryTransaction $sale): bool
    {
        return $this->viewSales($user) && $sale->type === 'sale';
    }

    public function view(User $user, InventoryTransaction $purchase): bool
    {
        return $user->isAdmin() && $purchase->type === 'purchase';
    }
}
