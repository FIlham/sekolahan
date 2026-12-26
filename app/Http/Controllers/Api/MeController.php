<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rules\Password;

class MeController extends Controller
{
    public function show(Request $request): User
    {
        return $request->user();
    }

    public function updatePassword(Request $request): Response
    {
        $data = $request->validate([
            'current_password' => 'required|current_password:sanctum',
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = $request->user();
        $user->update(['password' => $data['password']]);
        $user->tokens()->whereKeyNot($user->currentAccessToken()->id)->delete();

        return response()->noContent();
    }
}
