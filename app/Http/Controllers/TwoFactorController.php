<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

class TwoFactorController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        return view('security.index', [
            'user' => $user,
            'enabled' => ! empty($user->two_factor_secret),
            'confirmed' => ! empty($user->two_factor_confirmed_at),
        ]);
    }
}
