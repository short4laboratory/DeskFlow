<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Auth\Concerns\RedirectsAfterLogin;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;

class DemoLoginController extends Controller
{
    use RedirectsAfterLogin;

    /**
     * Log straight into the seeded demo account for the given role.
     */
    public function __invoke(Request $request, UserRole $role): RedirectResponse
    {
        abort_unless(Config::boolean('deskflow.demo_login'), 404);

        $user = User::where('email', Config::string("deskflow.demo_users.{$role->value}"))
            ->where('role', $role)
            ->first();

        if ($user === null) {
            return back()->withErrors([
                'demo' => 'The demo accounts have not been set up yet. Run "php artisan db:seed".',
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return $this->redirectAfterLogin($user);
    }
}
