<?php

namespace App\Policies;

use App\Models\FinanceTransaction;
use App\Models\User;

class FinanceTransactionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('finance.viewAny');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('finance.create');
    }

    public function reverse(User $user, FinanceTransaction $transaction): bool
    {
        return $user->hasPermissionTo('finance.reverse');
    }
}
