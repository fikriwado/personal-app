<?php

namespace App\Services\Settings;

use App\Models\User;
use App\Repositories\Auth\UserRepository;

class PasswordService
{
    public function __construct(private readonly UserRepository $users) {}

    public function update(User $user, string $password): User
    {
        return $this->users->update($user, ['password' => $password]);
    }
}
