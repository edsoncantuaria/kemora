<?php

namespace App\Policies;

use App\Models\ServiceContract;
use App\Models\User;

class ServiceContractPolicy
{
    public function view(User $user, ServiceContract $contract): bool
    {
        return $contract->user_id === $user->id;
    }

    public function update(User $user, ServiceContract $contract): bool
    {
        return $contract->user_id === $user->id;
    }

    public function delete(User $user, ServiceContract $contract): bool
    {
        return $contract->user_id === $user->id;
    }
}
