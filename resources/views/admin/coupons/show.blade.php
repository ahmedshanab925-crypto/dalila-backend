@extends('layouts.admin')

@section('title', $coupon->code . ' — DALILA Scarves Admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="font-serif text-2xl font-bold tracking-wide font-mono text-[#0F544D]">{{ $coupon->code }}</h1>
            <p class="text-xs text-[#64736E] mt-0.5">Promotional discount code summary</p>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('admin.coupons.edit', $coupon->id) }}" class="px-5 py-2 rounded-full bg-[#0F544D] hover:bg-[#0A3F39] text-white text-xs font-semibold shadow-sm transition">
                Edit Coupon
            </a>
            <form method="POST" action="{{ route('admin.coupons.destroy', $coupon->id) }}" class="inline" data-confirm-delete data-item-type="coupon" data-item-name="{{ $coupon->code }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-4 py-2 rounded-full border border-[#FECACA] bg-[#FDECEC] hover:bg-[#FEE2E2] text-xs font-semibold text-[#B42318] transition">
                    Delete
                </button>
            </form>
            <a href="{{ route('admin.coupons.index') }}" class="px-4 py-2 rounded-full border border-[#E3DFD7] bg-white hover:bg-[#F3EFE8] text-xs font-medium text-[#4A5A55] transition">
                &larr; Back
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-3 text-xs">
            <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Value &amp; Thresholds</h2>
            <div class="flex justify-between"><span class="text-[#64736E]">Discount</span><strong class="text-[#0F544D] text-sm">{{ $coupon->type === 'percentage' ? "{$coupon->value}%" : "{$coupon->value} EGP" }}</strong></div>
            <div class="flex justify-between"><span class="text-[#64736E]">Minimum Order</span><strong class="text-[#1F2D2A]">{{ $coupon->min_order_amount ? number_format($coupon->min_order_amount, 0).' EGP' : 'None' }}</strong></div>
            <div class="flex justify-between"><span class="text-[#64736E]">Status</span><span class="px-2.5 py-0.5 rounded-full font-semibold {{ $coupon->is_active ? 'bg-[#E7F6EC] text-[#15803D]' : 'bg-[#FDECEC] text-[#DC2626]' }}">{{ $coupon->is_active ? 'Active' : 'Inactive' }}</span></div>
        </div>

        <div class="bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-3 text-xs">
            <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Usage &amp; Expiration</h2>
            <div class="flex justify-between"><span class="text-[#64736E]">Redemptions</span><strong class="text-[#1F2D2A]">{{ $coupon->used_count }} / {{ $coupon->usage_limit ?? 'Unlimited' }}</strong></div>
            <div class="flex justify-between"><span class="text-[#64736E]">Linked Orders</span><strong class="text-[#0F544D]">{{ $coupon->orders_count }} orders</strong></div>
            <div class="flex justify-between"><span class="text-[#64736E]">Expires At</span><strong class="text-[#1F2D2A]">{{ $coupon->expires_at?->format('M d, Y H:i') ?? 'No expiry' }}</strong></div>
        </div>
    </div>
@endsection
