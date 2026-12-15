<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(): View
    {
        $coupons = Coupon::withCount('orders')->latest()->get();

        return view('admin.coupons.index', compact('coupons'));
    }

    public function create(): View
    {
        return view('admin.coupons.create');
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->filled('code')) {
            $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:coupons,code'],
            'type' => ['required', Rule::in(['percentage', 'fixed'])],
            'value' => ['required', 'numeric', 'min:0.01'],
            'min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($validated['type'] === 'percentage' && (float) $validated['value'] > 100) {
            return back()->withInput()->withErrors(['value' => 'Percentage coupon value cannot exceed 100%.']);
        }

        $validated['is_active'] = $request->boolean('is_active');
        Coupon::create($validated);
        $this->invalidateResourceCache('coupons', 'dashboard');

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon created successfully.');
    }

    public function show(int|string $id): View
    {
        $coupon = Coupon::withCount('orders')->findOrFail($id);

        return view('admin.coupons.show', compact('coupon'));
    }

    public function edit(int|string $id): View
    {
        $coupon = Coupon::findOrFail($id);

        return view('admin.coupons.edit', compact('coupon'));
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        $coupon = Coupon::findOrFail($id);

        if ($request->filled('code')) {
            $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('coupons', 'code')->ignore($coupon->id)],
            'type' => ['required', Rule::in(['percentage', 'fixed'])],
            'value' => ['required', 'numeric', 'min:0.01'],
            'min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($validated['type'] === 'percentage' && (float) $validated['value'] > 100) {
            return back()->withInput()->withErrors(['value' => 'Percentage coupon value cannot exceed 100%.']);
        }

        $validated['is_active'] = $request->boolean('is_active');
        $coupon->update($validated);
        $this->invalidateResourceCache('coupons', 'dashboard');

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon updated successfully.');
    }

    public function destroy(int|string $id): RedirectResponse
    {
        $coupon = Coupon::findOrFail($id);
        $coupon->delete();
        $this->invalidateResourceCache('coupons', 'dashboard');

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon deleted successfully.');
    }
}
