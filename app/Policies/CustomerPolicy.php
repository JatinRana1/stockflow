<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Customer $customer): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && ! config('app.public_demo');
    }

    public function update(User $user, Customer $customer): bool
    {
        return $this->create($user) && ! $customer->trashed();
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $user->isAdmin() && ! $customer->trashed();
    }
}
