<?php

namespace App\Http\Controllers\Auth\Concerns;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;

trait RedirectsAfterLogin
{
    /**
     * Back to the page that sent the user to log in, otherwise their home: the admin panel for
     * admins, the space catalog for members.
     */
    protected function redirectAfterLogin(User $user): RedirectResponse
    {
        $home = $user->isAdmin()
            ? Filament::getPanel('admin')->getUrl()
            : route('spaces.index', absolute: false);

        return redirect()->intended($home);
    }
}
