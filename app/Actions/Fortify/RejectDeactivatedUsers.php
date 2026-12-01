<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;

class RejectDeactivatedUsers
{
    /**
     * @param  Closure(Request): mixed  $next
     */
    public function handle(Request $request, Closure $next): mixed
    {
        $user = User::query()
            ->where(Fortify::username(), $request->input(Fortify::username()))
            ->first();

        if ($user !== null && $user->deactivated_at !== null && Hash::check((string) $request->input('password'), $user->password)) {
            throw ValidationException::withMessages([
                Fortify::username() => 'This account has been deactivated.',
            ]);
        }

        return $next($request);
    }
}
