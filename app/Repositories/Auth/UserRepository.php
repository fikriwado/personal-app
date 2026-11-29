<?php

namespace App\Repositories\Auth;

use App\Models\User;

class UserRepository
{
    /**
     * @param  array{name: string, email: string, password: string}  $attributes
     */
    public function create(array $attributes): User
    {
        return User::query()->create($attributes);
    }
}
