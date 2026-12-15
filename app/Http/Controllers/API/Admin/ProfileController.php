<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\API\BaseApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends BaseApiController
{
    /**
     * Show the authenticated admin profile.
     */
    public function show(Request $request): JsonResponse
    {
        return $this->successResponse($request->user(), 'Admin profile retrieved successfully', 200);
    }

    /**
     * Update the authenticated admin profile, including avatar and cover photo.
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'job_role' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:2048'],
            'cover_photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:2048'],
        ]);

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
        $this->invalidateResourceCache('dashboard', 'articles');

        return $this->successResponse($user->fresh(), 'Admin profile updated successfully', 200);
    }
}
