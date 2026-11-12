<?php

namespace App\Http\Controllers\Api;

use App\Actions\Fortify\CreateNewUser;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RegistrationController extends Controller
{
    public function store(Request $request, CreateNewUser $createNewUser): JsonResponse
    {
        $user = $createNewUser->create($request->only([
            'name',
            'email',
            'phone',
            'password',
            'password_confirmation',
        ]));

        $token = $user->createToken('crm-api')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Compte client créé avec succès.',
            'token' => $token,
            'user' => new UserResource($user->load('roles')),
        ], 201);
    }
}
