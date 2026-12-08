<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Facades\Auth;

trait AuthorizesRoles
{
    /** Abort with 403 unless the signed-in user is an Admin. */
    protected function authorizeAdmin(): void
    {
        abort_unless(Auth::user()->role === 'Admin', 403);
    }

    protected function isOperator(): bool
    {
        return Auth::user()->role === 'Operator';
    }
}
