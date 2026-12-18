<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Api\V1\Controller;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Resources\Api\V1\StaffResource;
use Illuminate\Http\JsonResponse;

class LoginController extends Controller
{
    public function __invoke(LoginRequest $request): JsonResponse
    {
        $user = $request->authenticate();

        if (! $user->is_active) {
            auth()->logout();

            return response()->json([
                'message' => 'This staff account is disabled.',
                'error_code' => 'STAFF_ACCOUNT_DISABLED',
            ], 403);
        }

        $token = $user->createToken('staff-session');

        return response()->json([
            'token' => $token->plainTextToken,
            'user' => new StaffResource($user->load('hotel')),
        ]);
    }
}
