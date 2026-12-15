<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $roleFilter = $request->query('role');
        $search = trim((string) $request->query('search', ''));

        $customers = User::withCount('orders')
            ->when(in_array($roleFilter, ['customer', 'admin'], true), fn ($q) => $q->where('role', $roleFilter))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $aggregates = User::selectRaw("COUNT(*) as all_count, SUM(CASE WHEN role = 'customer' THEN 1 ELSE 0 END) as customers_count, SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admins_count")->first();

        $counts = [
            'all' => (int) ($aggregates->all_count ?? 0),
            'customers' => (int) ($aggregates->customers_count ?? 0),
            'admins' => (int) ($aggregates->admins_count ?? 0),
        ];

        return view('admin.customers.index', compact('customers', 'counts', 'roleFilter', 'search'));
    }

    public function create(): View
    {
        return view('admin.customers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['sometimes', Rule::in(['customer', 'admin'])],
            'job_role' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:2048'],
        ]);

        $role = $validated['role'] ?? 'customer';
        $isActive = $request->boolean('is_active');
        unset($validated['role'], $validated['is_active']);

        if ($request->hasFile('avatar')) {
            $validated['avatar'] = $this->saveUploadedImage($request->file('avatar'), 'customers');
        }

        $user = new User($validated);
        $user->role = $role;
        $user->is_active = $isActive;
        $user->save();
        $this->invalidateResourceCache('customers', 'dashboard');

        return redirect()->route('admin.customers.index')->with('success', 'User account created successfully.');
    }

    public function show(int|string $id): View
    {
        $customer = User::with(['orders' => fn ($q) => $q->withCount('items')->latest()])->withCount('orders')->findOrFail($id);

        return view('admin.customers.show', compact('customer'));
    }

    public function edit(int|string $id): View
    {
        $customer = User::findOrFail($id);

        return view('admin.customers.edit', compact('customer'));
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        $customer = User::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($customer->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['sometimes', Rule::in(['customer', 'admin'])],
            'job_role' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:2048'],
        ]);

        $requestedRole = $validated['role'] ?? $customer->role;
        $requestedActive = $request->boolean('is_active');

        if ((int) $customer->id === (int) auth()->id()) {
            if ($requestedRole !== 'admin') {
                return back()->withInput()->with('error', 'Safety guard: you cannot demote your own admin account.');
            }
            if (! $requestedActive) {
                return back()->withInput()->with('error', 'Safety guard: you cannot deactivate your own admin account.');
            }
        }

        if (empty($validated['password'])) {
            unset($validated['password']);
        }
        unset($validated['role'], $validated['is_active']);

        if ($request->hasFile('avatar')) {
            $this->deletePublicFile($customer->avatar);
            $validated['avatar'] = $this->saveUploadedImage($request->file('avatar'), 'customers');
        }

        $customer->fill($validated);
        $customer->role = $requestedRole;
        $customer->is_active = $requestedActive;
        $customer->save();
        $this->invalidateResourceCache('customers', 'orders', 'dashboard');

        return redirect()->route('admin.customers.index')->with('success', 'User updated successfully.');
    }

    public function toggleRole(Request $request, int|string $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        if ((int) $user->id === (int) auth()->id()) {
            return back()->with('error', 'Safety guard: you cannot demote your own admin account.');
        }

        $nextRole = $request->input('role');
        if (! in_array($nextRole, ['customer', 'admin'], true)) {
            $nextRole = $user->role === 'admin' ? 'customer' : 'admin';
        }

        $user->forceFill(['role' => $nextRole])->save();
        $this->invalidateResourceCache('customers', 'dashboard');

        $label = $nextRole === 'admin' ? 'promoted to Admin' : 'changed to Customer';

        return back()->with('success', "{$user->name} has been {$label}.");
    }

    public function toggleStatus(int|string $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        if ((int) $user->id === (int) auth()->id()) {
            return back()->with('error', 'Safety guard: you cannot deactivate your own admin account.');
        }

        $user->forceFill(['is_active' => ! $user->is_active])->save();
        $this->invalidateResourceCache('customers', 'dashboard');

        $state = $user->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "{$user->name}'s account has been {$state}.");
    }

    public function destroy(int|string $id): RedirectResponse
    {
        $customer = User::findOrFail($id);

        if ((int) $customer->id === (int) auth()->id()) {
            return back()->with('error', 'Safety guard: you cannot delete your own logged-in admin account.');
        }

        $this->deletePublicFile($customer->avatar);
        $this->deletePublicFile($customer->cover_photo);
        $customer->delete();
        $this->invalidateResourceCache('customers', 'orders', 'notifications', 'cart_items', 'wishlists', 'dashboard');

        return redirect()->route('admin.customers.index')->with('success', 'User deleted successfully.');
    }
}
