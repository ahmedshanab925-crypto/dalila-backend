@extends('layouts.admin')

@section('title', 'Edit Order #' . $order->order_number . ' — DALILA Scarves Admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="font-serif text-2xl font-bold tracking-wide text-[#1F2D2A]">Edit Order #{{ $order->order_number }}</h1>
            <p class="text-xs text-[#64736E] mt-0.5">Update fulfillment status, payment confirmation, or delivery address.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.orders.show', $order->id) }}" class="px-4 py-2 rounded-xl border border-[#E3DFD7] bg-white hover:border-[#0F544D] text-xs font-medium text-[#4A5A55] hover:text-[#0F544D] transition">
                View Order
            </a>
            <a href="{{ route('admin.orders.index') }}" class="px-4 py-2 rounded-xl border border-[#E3DFD7] bg-white hover:border-[#0F544D] text-xs font-medium text-[#4A5A55] hover:text-[#0F544D] transition">
                &larr; Back to Orders
            </a>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.orders.update', $order->id) }}" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf
        @method('PUT')

        <div class="lg:col-span-8 bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-5">
            <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Fulfillment &amp; Delivery</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Order Status *</label>
                    <select name="status" class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                        @foreach (['processing', 'shipped', 'completed', 'cancelled'] as $st)
                            <option value="{{ $st }}" {{ old('status', $order->status) === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Payment Status *</label>
                    <select name="payment_status" class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                        @foreach (['pending', 'paid', 'failed'] as $ps)
                            <option value="{{ $ps }}" {{ old('payment_status', $order->payment_status) === $ps ? 'selected' : '' }}>{{ ucfirst($ps) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Payment Method</label>
                    <select name="payment_method" class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                        @foreach (['cash_on_delivery', 'card', 'instapay'] as $pm)
                            <option value="{{ $pm }}" {{ old('payment_method', $order->payment_method) === $pm ? 'selected' : '' }}>{{ str_replace('_', ' ', ucfirst($pm)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Shipping Cost (EGP)</label>
                    <input type="number" step="0.01" min="0" name="shipping_cost" value="{{ old('shipping_cost', $order->shipping_cost) }}" class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Shipping Address</label>
                <textarea name="shipping_address" rows="3" class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">{{ old('shipping_address', $order->shipping_address) }}</textarea>
            </div>
        </div>

        <div class="lg:col-span-4 space-y-5">
            <div class="bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-3 text-xs">
                <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Order Totals</h2>
                <div class="flex justify-between"><span class="text-[#64736E]">Customer</span><strong class="text-[#1F2D2A]">{{ $order->user?->name ?? 'Guest' }}</strong></div>
                <div class="flex justify-between"><span class="text-[#64736E]">Subtotal</span><strong class="text-[#1F2D2A]">{{ number_format($order->subtotal, 0) }} EGP</strong></div>
                <div class="flex justify-between"><span class="text-[#64736E]">Discount</span><strong class="text-[#0F544D]">-{{ number_format($order->discount_amount, 0) }} EGP</strong></div>
                <div class="flex justify-between pt-2 border-t border-[#EFECE4] text-sm"><span class="font-semibold text-[#1F2D2A]">Total</span><strong class="text-[#0F544D]">{{ number_format($order->total_price, 0) }} EGP</strong></div>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="flex-1 px-5 py-3 rounded-full bg-[#0F544D] hover:bg-[#0A3F39] text-white text-xs font-semibold shadow-[0_8px_18px_-4px_rgba(15,84,77,0.3)] transition">
                    Update Order
                </button>
                <a href="{{ route('admin.orders.show', $order->id) }}" class="px-5 py-3 rounded-full border border-[#E3DFD7] bg-white hover:bg-[#F3EFE8] text-xs font-semibold text-[#4A5A55] transition">
                    Back
                </a>
            </div>
        </div>
    </form>
@endsection
