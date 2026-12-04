<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $returnTo = $request->input('return_to') ?: session('url.intended');

        $request->session()->regenerate();

        if ($returnTo) {
            $parsedHost = parse_url($returnTo, PHP_URL_HOST);
            $appHost = $request->getHost();
            $isLocalDev = in_array($parsedHost, ['localhost', '127.0.0.1', $appHost], true);
            if (empty($parsedHost) || $isLocalDev) {
                return redirect()->to($returnTo);
            }
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
