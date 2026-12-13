<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\API\BaseApiController;
use App\Models\Coupon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CouponController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $suffix = 'admin_index:'.md5(json_encode($request->query()));

        $coupons = $this->rememberResource('coupons', $suffix, function () use ($request) {
            $query = Coupon::query()->withCount('orders');

            if ($request->filled('is_active')) {
                $query->where('is_active', filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN));
            }

            if ($request->filled('search')) {
                $query->where('code', 'like', '%'.$request->input('search').'%');
            }

            return $query->latest()->get();
        }, 15);

        return $this->successResponse($coupons, 'Coupons retrieved successfully', 200);
    }

    public function show(int|string $id): JsonResponse
    {
        $coupon = $this->rememberResource('coupons', "admin_show:{$id}", function () use ($id) {
            return Coupon::withCount('orders')->find($id);
        }, 15);

        if (! $coupon) {
            return $this->errorResponse('Coupon not found.', 404);
        }

        return $this->successResponse($coupon, 'Coupon retrieved successfully', 200);
    }

    public function store(Request $request): JsonResponse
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
            'used_count' => ['sometimes', 'integer', 'min:0'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($validated['type'] === 'percentage' && $validated['value'] > 100) {
            return $this->errorResponse('Percentage coupon value cannot exceed 100.', 422, [
                'value' => ['Percentage coupon value cannot exceed 100.'],
            ]);
        }

        $coupon = Coupon::create($validated);
        $this->invalidateResourceCache('coupons', 'dashboard');

        return $this->successResponse($coupon->fresh(), 'Coupon created successfully', 201);
    }

    public function update(Request $request, int|string $id): JsonResponse
    {
        $coupon = Coupon::find($id);

        if (! $coupon) {
            return $this->errorResponse('Coupon not found.', 404);
        }

        if ($request->filled('code')) {
            $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        }

        $validated = $request->validate([
            'code' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('coupons', 'code')->ignore($coupon->id)],
            'type' => ['sometimes', 'required', Rule::in(['percentage', 'fixed'])],
            'value' => ['sometimes', 'required', 'numeric', 'min:0.01'],
            'min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'used_count' => ['sometimes', 'integer', 'min:0'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $effectiveType = $validated['type'] ?? $coupon->type;
        $effectiveValue = $validated['value'] ?? $coupon->value;

        if ($effectiveType === 'percentage' && $effectiveValue > 100) {
            return $this->errorResponse('Percentage coupon value cannot exceed 100.', 422, [
                'value' => ['Percentage coupon value cannot exceed 100.'],
            ]);
        }

        $coupon->update($validated);
        $this->invalidateResourceCache('coupons', 'dashboard');

        return $this->successResponse($coupon->fresh(), 'Coupon updated successfully', 200);
    }

    public function destroy(int|string $id): JsonResponse
    {
        $coupon = Coupon::find($id);

        if (! $coupon) {
            return $this->errorResponse('Coupon not found.', 404);
        }

        $coupon->delete();
        $this->invalidateResourceCache('coupons', 'dashboard');

        return $this->messageResponse('Coupon deleted successfully', 200);
    }
}
