<?php

namespace App\Http\Responses;

use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use Illuminate\Http\RedirectResponse;

/**
 * Logging out of the admin panel lands on the public catalog. (Filament's default would send the
 * user to /admin, which bounces a guest to /login.)
 */
class FilamentLogoutResponse implements LogoutResponse
{
    public function toResponse($request): RedirectResponse
    {
        return to_route('spaces.index');
    }
}
