@extends('layouts.admin')

@section('title', 'Discount Coupons — DALILA Scarves Admin')

@section('content')
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-semibold text-[#1F2D2A]">Discount Coupons</h1>
            <p class="text-xs text-[#64736E] mt-0.5">Create and manage promotional discount codes.</p>
        </div>
        <a href="{{ route('admin.coupons.create') }}" class="px-4 py-2.5 rounded-lg bg-[#0F544D] hover:bg-[#0A3F39] text-white text-xs font-medium shadow-sm transition">
            + Create Discount Coupon
        </a>
    </div>

    <div class="bg-white rounded-xl border border-[#E3DFD7] shadow-sm p-5">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="bg-[#F3EFE8] text-xs font-medium text-[#64736E]">
                        <th class="py-2.5 px-3 rounded-l-lg">Code</th>
                        <th class="py-2.5 px-3">Discount</th>
                        <th class="py-2.5 px-3">Usage</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 rounded-r-lg text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EFECE4]">
                    @forelse ($coupons as $coupon)
                        <tr class="hover:bg-[#FAF7F2] transition">
                            <td class="py-3.5 px-3 font-mono font-semibold text-[#0F544D]">
                                <a href="{{ route('admin.coupons.show', $coupon->id) }}" class="hover:underline">{{ $coupon->code }}</a>
                            </td>
                            <td class="py-3.5 px-3 text-[13px] font-medium text-[#1F2D2A]">{{ $coupon->type === 'percentage' ? "{$coupon->value}%" : "{$coupon->value}EGP" }}</td>
                            <td class="py-3.5 px-3 text-[13px] text-[#4A5A55]">{{ $coupon->used_count }} / {{ $coupon->usage_limit ?? '∞' }}</td>
                            <td class="py-3.5 px-3 text-center">
                                <span class="inline-block px-3 py-1 rounded-md text-[11px] font-medium {{ $coupon->is_active ? 'bg-[#E7F6EC] text-[#15803D]' : 'bg-[#FDECEC] text-[#DC2626]' }}">
                                    {{ $coupon->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3 text-right text-xs space-x-3">
                                <a href="{{ route('admin.coupons.show', $coupon->id) }}" class="text-[#4A5A55] hover:text-[#0F544D]">View</a>
                                <a href="{{ route('admin.coupons.edit', $coupon->id) }}" class="text-[#0F544D] font-medium hover:underline">Edit</a>
                                <form method="POST" action="{{ route('admin.coupons.destroy', $coupon->id) }}" class="inline" data-confirm-delete data-item-type="coupon" data-item-name="{{ $coupon->code }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[#DC2626] hover:underline">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-xs text-[#64736E]">No coupons found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
