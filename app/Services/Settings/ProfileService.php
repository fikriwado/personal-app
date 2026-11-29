<?php

namespace App\Services\Settings;

use App\Models\User;
use App\Repositories\Auth\UserRepository;

class ProfileService
{
    public function __construct(private readonly UserRepository $users) {}

    /**
     * @param  array{name: string, email: string}  $attributes
     */
    public function update(User $user, array $attributes): User
    {
        return $this->users->update($user, $attributes);
    }
}
