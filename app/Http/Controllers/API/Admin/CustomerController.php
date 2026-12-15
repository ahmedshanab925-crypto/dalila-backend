<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\API\BaseApiController;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $suffix = 'admin_index:'.md5(json_encode($request->query()));

        $customers = $this->rememberResource('customers', $suffix, function () use ($request) {
            $query = User::where('role', 'customer')->withCount('orders');

            if ($request->filled('is_active')) {
                $query->where('is_active', filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN));
            }

            if ($request->filled('city')) {
                $query->where('city', $request->input('city'));
            }

            if ($request->filled('search')) {
                $search = $request->input('search');
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            }

            $perPage = min(max($request->integer('per_page', 15), 1), 100);

            return $query->latest()->paginate($perPage);
        }, 15);

        return $this->successResponse($customers, 'Customers retrieved successfully', 200);
    }

    public function show(int|string $id): JsonResponse
    {
        $customer = $this->rememberResource('customers', "admin_show:{$id}", function () use ($id) {
            return User::where('role', 'customer')
                ->with(['orders.items', 'notifications'])
                ->withCount('orders')
                ->find($id);
        }, 15);

        if (! $customer) {
            return $this->errorResponse('Customer not found.', 404);
        }

        return $this->successResponse($customer, 'Customer retrieved successfully', 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:2048'],
            'cover_photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:2048'],
        ]);

        $isActive = array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true;
        unset($validated['is_active']);

        if ($request->hasFile('avatar')) {
            $validated['avatar'] = $this->saveUploadedImage($request->file('avatar'), 'customers');
        }

        if ($request->hasFile('cover_photo')) {
            $validated['cover_photo'] = $this->saveUploadedImage($request->file('cover_photo'), 'customers');
        }

        $customer = new User($validated);
        $customer->role = 'customer';
        $customer->is_active = $isActive;
        $customer->save();
        $this->invalidateResourceCache('customers', 'dashboard');

        return $this->successResponse($customer->fresh(), 'Customer created successfully', 201);
    }

    public function update(Request $request, int|string $id): JsonResponse
    {
        $customer = User::where('role', 'customer')->find($id);

        if (! $customer) {
            return $this->errorResponse('Customer not found.', 404);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($customer->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:8'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:2048'],
            'cover_photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:2048'],
        ]);

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        if ($request->hasFile('avatar')) {
            $this->deletePublicFile($customer->avatar);
            $validated['avatar'] = $this->saveUploadedImage($request->file('avatar'), 'customers');
        }

        if ($request->hasFile('cover_photo')) {
            $this->deletePublicFile($customer->cover_photo);
            $validated['cover_photo'] = $this->saveUploadedImage($request->file('cover_photo'), 'customers');
        }

        if (array_key_exists('is_active', $validated)) {
            $customer->is_active = (bool) $validated['is_active'];
            unset($validated['is_active']);
        }

        $customer->fill($validated)->save();
        $this->invalidateResourceCache('customers', 'orders', 'dashboard');

        return $this->successResponse($customer->fresh(), 'Customer updated successfully', 200);
    }

    public function destroy(int|string $id): JsonResponse
    {
        $customer = User::where('role', 'customer')->find($id);

        if (! $customer) {
            return $this->errorResponse('Customer not found.', 404);
        }

        $this->deletePublicFile($customer->avatar);
        $this->deletePublicFile($customer->cover_photo);

        $customer->delete();
        $this->invalidateResourceCache('customers', 'orders', 'notifications', 'cart_items', 'wishlists', 'dashboard');

        return $this->messageResponse('Customer deleted successfully', 200);
    }
}
