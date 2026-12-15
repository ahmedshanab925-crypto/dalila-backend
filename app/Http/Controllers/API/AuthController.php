<?php

namespace App\Http\Controllers\API;

use App\Http\Requests\API\ForgotPasswordRequest;
use App\Http\Requests\API\LoginRequest;
use App\Http\Requests\API\RegisterRequest;
use App\Http\Requests\API\ResetPasswordRequest;
use App\Http\Requests\API\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class AuthController extends BaseApiController
{
    /**
     * Register a new storefront customer account and issue a Sanctum token.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = User::forceCreate([
            'name' => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
            'role' => 'customer',
            'city' => $validated['city'] ?? null,
            'address' => $validated['address'] ?? null,
            'is_active' => true,
            'last_login_at' => now(),
        ]);

        $token = $user->createToken('storefront-token')->plainTextToken;
        $this->invalidateResourceCache('customers', 'dashboard');

        return $this->successResponse([
            'user' => $user,
            'token' => $token,
            'token_type' => 'Bearer',
        ], 'Customer registered successfully', 201);
    }

    /**
     * Authenticate a storefront user and issue a Sanctum token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if (! $user || ! $user->password || ! Hash::check($validated['password'], $user->password)) {
            return $this->errorResponse('Invalid email or password.', 401);
        }

        if (! $user->is_active) {
            return $this->errorResponse('Your account has been deactivated.', 403);
        }

        $user->forceFill(['last_login_at' => now()])->save();
        $token = $user->createToken('storefront-token')->plainTextToken;

        return $this->successResponse([
            'user' => $user->fresh(),
            'token' => $token,
            'token_type' => 'Bearer',
        ], 'Logged in successfully', 200);
    }

    /**
     * Return the currently authenticated user profile.
     */
    public function me(Request $request): JsonResponse
    {
        return $this->successResponse($request->user(), 'Profile retrieved successfully', 200);
    }

    /**
     * Update the authenticated customer profile, including avatar and cover photo.
     */
    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validated();

        if ($request->hasFile('avatar')) {
            $this->deletePublicFile($user->avatar);
            $validated['avatar'] = $this->saveUploadedImage($request->file('avatar'), 'users');
        }

        if ($request->hasFile('cover_photo')) {
            $this->deletePublicFile($user->cover_photo);
            $validated['cover_photo'] = $this->saveUploadedImage($request->file('cover_photo'), 'users');
        }

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $user->update($validated);
        $this->invalidateResourceCache('customers', 'dashboard', 'articles');

        return $this->successResponse($user->fresh(), 'Profile updated successfully', 200);
    }

    /**
     * Revoke the current access token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return $this->messageResponse('Logged out successfully', 200);
    }

    /**
     * Initiate Google OAuth 2.0 stateless sign-in (returns authorization URL for SPA JSON clients or redirects).
     */
    public function googleRedirect(Request $request): JsonResponse|RedirectResponse
    {
        if (! $this->isGoogleOAuthConfigured()) {
            $message = 'Google Sign-In is not configured yet. Please add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET to the backend environment.';

            return $request->expectsJson()
                ? $this->errorResponse($message, 503)
                : redirect($this->frontendGoogleCallbackUrl(['error' => $message]));
        }

        try {
            $redirectResponse = Socialite::driver('google')->stateless()->redirect();

            if ($request->expectsJson() || $request->boolean('json')) {
                return $this->successResponse([
                    'url' => $redirectResponse->getTargetUrl(),
                ], 'Google authorization URL generated', 200);
            }

            return $redirectResponse;
        } catch (Throwable $e) {
            Log::warning('Google OAuth redirect initialization failed', ['error' => $e->getMessage()]);
            $message = 'Could not connect to Google Sign-In. Please verify your Google OAuth configuration.';

            return $request->expectsJson()
                ? $this->errorResponse($message, 503)
                : redirect($this->frontendGoogleCallbackUrl(['error' => $message]));
        }
    }

    /**
     * Handle Google OAuth 2.0 callback, match/link/create customer user, and issue a Sanctum token.
     */
    public function googleCallback(Request $request): JsonResponse|RedirectResponse
    {
        if (! $this->isGoogleOAuthConfigured()) {
            $message = 'Google Sign-In is not configured yet. Please add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET to the backend environment.';

            return $request->expectsJson()
                ? $this->errorResponse($message, 503)
                : redirect($this->frontendGoogleCallbackUrl(['error' => $message]));
        }

        if ($request->filled('error')) {
            $message = 'Google sign-in was cancelled or denied.';

            return $request->expectsJson()
                ? $this->errorResponse($message, 400)
                : redirect($this->frontendGoogleCallbackUrl(['error' => $message]));
        }

        try {
            $googleUser = Socialite::driver('google')->stateless()->user();
        } catch (Throwable $e) {
            Log::warning('Google OAuth callback failed', ['error' => $e->getMessage()]);
            $message = 'Google authentication failed or expired. Please try again.';

            return $request->expectsJson()
                ? $this->errorResponse($message, 401)
                : redirect($this->frontendGoogleCallbackUrl(['error' => $message]));
        }

        $googleId = trim((string) $googleUser->getId());
        $email = strtolower(trim((string) $googleUser->getEmail()));
        $name = trim((string) ($googleUser->getName() ?: $googleUser->getNickname() ?: 'DALILA Guest'));
        $avatar = $googleUser->getAvatar() ?: null;
        $rawGoogleProfile = is_array($googleUser->user ?? null) ? $googleUser->user : [];
        $emailVerifiedFlag = $rawGoogleProfile['email_verified'] ?? $rawGoogleProfile['verified_email'] ?? true;
        $isEmailVerified = filter_var($emailVerifiedFlag, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true;

        if ($googleId === '' || $email === '' || ! $isEmailVerified) {
            $message = 'Google did not provide a verified email address for this account.';

            return $request->expectsJson()
                ? $this->errorResponse($message, 422)
                : redirect($this->frontendGoogleCallbackUrl(['error' => $message]));
        }

        $user = User::where('google_id', $googleId)
            ->orWhere('email', $email)
            ->first();

        $isNew = false;

        if ($user) {
            if (! $user->is_active) {
                $message = 'Your account has been deactivated.';

                return $request->expectsJson()
                    ? $this->errorResponse($message, 403)
                    : redirect($this->frontendGoogleCallbackUrl(['error' => $message]));
            }

            $updates = ['last_login_at' => now()];
            if (! $user->google_id) {
                $updates['google_id'] = $googleId;
            }
            if (! $user->email_verified_at) {
                $updates['email_verified_at'] = now();
            }
            if (! $user->avatar && $avatar) {
                $updates['avatar'] = $avatar;
            }
            $user->forceFill($updates)->save();
        } else {
            $user = User::forceCreate([
                'name' => $name,
                'email' => $email,
                'google_id' => $googleId,
                'avatar' => $avatar,
                'password' => null,
                'role' => 'customer',
                'is_active' => true,
                'email_verified_at' => now(),
                'last_login_at' => now(),
            ]);
            $isNew = true;
            $this->invalidateResourceCache('customers', 'dashboard');
        }

        $token = $user->createToken('storefront-token')->plainTextToken;
        $freshUser = $user->fresh();

        if ($request->expectsJson()) {
            return $this->successResponse([
                'user' => $freshUser,
                'token' => $token,
                'token_type' => 'Bearer',
                'is_new' => $isNew,
            ], 'Signed in with Google successfully', 200);
        }

        return redirect($this->frontendGoogleCallbackUrl([], [
            'token' => $token,
            'is_new' => $isNew ? '1' : '0',
        ]));
    }

    /**
     * Send a password reset link pointing to the storefront /reset-password route.
     * Always returns the same generic success message to prevent email enumeration.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $email = strtolower(trim($request->validated('email')));
        $user = User::where('email', $email)->first();

        if ($user && $user->is_active) {
            Password::sendResetLink(['email' => $email]);
        }

        return $this->messageResponse(
            'If an account with that email exists, a password reset link has been sent.',
            200
        );
    }

    /**
     * Reset the user's password (including Google-only accounts), delete the reset token,
     * and revoke all active Sanctum tokens for security.
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $email = strtolower(trim($validated['email']));

        $targetUser = User::where('email', $email)->first();
        if ($targetUser && ! $targetUser->is_active && Password::tokenExists($targetUser, $validated['token'])) {
            return $this->errorResponse('Your account has been deactivated.', 403);
        }

        $status = Password::reset(
            [
                'email' => $email,
                'password' => $validated['password'],
                'password_confirmation' => $validated['password_confirmation'],
                'token' => $validated['token'],
            ],
            function (User $user, string $password): void {
                $updates = [
                    'password' => $password,
                ];

                if (! $user->email_verified_at) {
                    $updates['email_verified_at'] = now();
                }

                $user->forceFill($updates);
                $user->setRememberToken(Str::random(60));
                $user->save();

                // Revoke every existing Sanctum personal access token after password reset
                $user->tokens()->delete();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return $this->errorResponse(__($status), 422);
        }

        return $this->messageResponse('Your password has been reset successfully. Please sign in with your new password.', 200);
    }

    private function isGoogleOAuthConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }

    private function frontendGoogleCallbackUrl(array $query = [], array $fragment = []): string
    {
        $base = rtrim((string) config('store.frontend_url', 'http://localhost:5173'), '/').'/auth/google/callback';

        if (! empty($query)) {
            $base .= '?'.http_build_query($query);
        }

        if (! empty($fragment)) {
            $base .= '#'.http_build_query($fragment);
        }

        return $base;
    }
}
