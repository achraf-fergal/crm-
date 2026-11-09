<?php

namespace App\Http\Controllers;

use App\Models\LoginHistory;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class LoginHistoryController extends Controller implements HasMiddleware
{
    /**
     * Middleware
     */
    public static function middleware(): array
    {
        return [
            new Middleware(
                'permission:login-history.view',
                only: ['index']
            ),
        ];
    }

    /**
     * Afficher l'historique des connexions
     */
    public function index(Request $request)
    {
        $search = $request->search;

        $histories = LoginHistory::with('user')

            ->when($search, function ($query) use ($search) {

                $query->where(function ($q) use ($search) {

                    $q->whereHas('user', function ($user) use ($search) {

                        $user->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");

                    })
                        ->orWhere('ip_address', 'like', "%{$search}%")
                        ->orWhere('browser', 'like', "%{$search}%")
                        ->orWhere('platform', 'like', "%{$search}%")
                        ->orWhere('device', 'like', "%{$search}%")
                        ->orWhere('status', 'like', "%{$search}%");

                });

            })

            ->latest()

            ->paginate(10);

        return view('login_histories.index', compact(
            'histories',
            'search'
        ));
    }
}
