<?php

namespace App\Http\Controllers\API;

use App\Http\Requests\API\ValidateCouponRequest;
use App\Models\Coupon;
use Illuminate\Http\JsonResponse;

class CouponController extends BaseApiController
{
    /**
     * Validate a coupon code against an order subtotal for storefront checkout.
     */
    public function validateCode(ValidateCouponRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $coupon = Coupon::where('code', strtoupper(trim($validated['code'])))->first();

        if (! $coupon) {
            return $this->errorResponse('Coupon not found.', 404);
        }

        if (! $coupon->is_active || ($coupon->expires_at && $coupon->expires_at->isPast())) {
            return $this->errorResponse('Coupon is inactive or expired.', 422);
        }

        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            return $this->errorResponse('Coupon usage limit has been reached.', 422);
        }

        if ($coupon->min_order_amount !== null && $validated['subtotal'] < (float) $coupon->min_order_amount) {
            return $this->errorResponse("Minimum order amount of {$coupon->min_order_amount} is required.", 422);
        }

        $discount = $coupon->type === 'percentage'
            ? round((float) $validated['subtotal'] * ((float) $coupon->value / 100), 2)
            : min((float) $coupon->value, (float) $validated['subtotal']);

        return $this->successResponse([
            'coupon' => $coupon,
            'discount_amount' => $discount,
        ], 'Coupon is valid', 200);
    }
}
