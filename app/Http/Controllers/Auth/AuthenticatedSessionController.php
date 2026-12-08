<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\RedirectsAfterLogin;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    use RedirectsAfterLogin;

    public function create(Request $request): Response
    {
        // "Log in to book" links pass the page to come back to. Only same-site paths are accepted,
        // so the parameter can't be used to bounce users to another site after logging in.
        $redirect = $request->query('redirect');

        if (is_string($redirect) && self::isLocalPath($redirect)) {
            $request->session()->put('url.intended', $redirect);
        }

        return Inertia::render('auth/login', [
            'demoLogin' => Config::boolean('deskflow.demo_login'),
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        return $this->redirectAfterLogin($request->user());
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('spaces.index');
    }

    private static function isLocalPath(string $path): bool
    {
        // "//evil.com" and "/\evil.com" are protocol-relative URLs to other hosts in browsers.
        return str_starts_with($path, '/')
            && ! str_starts_with($path, '//')
            && ! str_contains($path, '\\');
    }
}
