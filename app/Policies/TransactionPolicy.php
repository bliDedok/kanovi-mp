<?php

namespace App\Policies;

use App\Models\User;

class TransactionPolicy
{
    public function manageOrders(User $user): bool
    {
        return $user->is_active && $user->role === 'kasir';
    }

    public function confirmPayment(User $user): bool
    {
        return $user->is_active && $user->role === 'kasir';
    }

    public function cancelPayment(User $user): bool
    {
        return $user->is_active && $user->role === 'kasir';
    }

    public function updateQueue(User $user): bool
    {
        return $user->is_active && $user->role === 'barista';
    }

    public function viewReports(User $user): bool
    {
        return $user->is_active && $user->role === 'pemilik';
    }

    public function viewAuditLogs(User $user): bool
    {
        return $user->is_active && $user->role === 'pemilik';
    }
}
