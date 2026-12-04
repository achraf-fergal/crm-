<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Actions\Fortify\CreateNewUser;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request, CreateNewUser $createNewUser): RedirectResponse
    {
        $user = $createNewUser->create($request->only([
            'name',
            'email',
            'phone',
            'password',
            'password_confirmation',
        ]));

        event(new Registered($user));

        $intended = session('url.intended');

        Auth::login($user);
        $request->session()->regenerate();

        if ($intended) {
            session()->put('url.intended', $intended);
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
