<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\API\BaseApiController;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminAuthController extends BaseApiController
{
    /**
     * Authenticate an administrator for the DALILA Dashboard API.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if (! $user || ! $user->password || ! Hash::check($validated['password'], $user->password)) {
            return $this->errorResponse('Invalid admin credentials.', 401);
        }

        if ($user->role !== 'admin') {
            return $this->errorResponse('Forbidden. Admin privileges required.', 403);
        }

        if (! $user->is_active) {
            return $this->errorResponse('Admin account is inactive.', 403);
        }

        $user->forceFill(['last_login_at' => now()])->save();
        $token = $user->createToken('admin-dashboard-token')->plainTextToken;

        return $this->successResponse([
            'user' => $user->fresh(),
            'token' => $token,
            'token_type' => 'Bearer',
        ], 'Admin logged in successfully', 200);
    }

    /**
     * Return the currently authenticated admin user.
     */
    public function me(Request $request): JsonResponse
    {
        return $this->successResponse($request->user(), 'Admin profile retrieved successfully', 200);
    }

    /**
     * Revoke the current admin access token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return $this->messageResponse('Admin logged out successfully', 200);
    }
}
