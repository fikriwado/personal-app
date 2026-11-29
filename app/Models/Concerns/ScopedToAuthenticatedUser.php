<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

trait ScopedToAuthenticatedUser
{
    /**
     * Keep implicit route bindings from resolving records owned by other users.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return parent::resolveRouteBindingQuery($query, $value, $field)
            ->when(
                Auth::id() !== null,
                fn (Builder $query): Builder => $query->where($this->qualifyColumn('user_id'), Auth::id()),
            );
    }
}
