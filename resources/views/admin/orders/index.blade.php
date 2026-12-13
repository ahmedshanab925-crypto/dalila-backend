@extends('layouts.admin')

@section('title', 'Orders — DALILA Scarves Admin')

@section('content')
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-semibold text-[#1F2D2A]">Orders</h1>
            <p class="text-xs text-[#64736E] mt-0.5">Track customer orders, fulfillment statuses, and payments.</p>
        </div>
        <a href="{{ route('admin.orders.create') }}" class="px-4 py-2.5 rounded-lg bg-[#0F544D] hover:bg-[#0A3F39] text-white text-xs font-medium shadow-sm transition">
            + Create Order
        </a>
    </div>

    <div class="bg-white rounded-xl border border-[#E3DFD7] shadow-sm p-5">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="bg-[#F3EFE8] text-xs font-medium text-[#64736E]">
                        <th class="py-2.5 px-3 rounded-l-lg">Order</th>
                        <th class="py-2.5 px-3">Customer</th>
                        <th class="py-2.5 px-3">Products</th>
                        <th class="py-2.5 px-3">Total</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 rounded-r-lg text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EFECE4]">
                    @forelse ($orders as $order)
                        @php
                            $badgeClass = match ($order->status) {
                                'completed' => 'bg-[#E7F6EC] text-[#15803D]',
                                'processing' => 'bg-[#FEF3C7] text-[#D97706]',
                                'cancelled' => 'bg-[#FDECEC] text-[#DC2626]',
                                'shipped' => 'bg-[#E0F2FE] text-[#0369A1]',
                                default => 'bg-[#EFECE4] text-[#4A5A55]',
                            };
                        @endphp
                        <tr class="hover:bg-[#FAF7F2] transition">
                            <td class="py-3.5 px-3 text-[13px] font-medium text-[#64736E]">
                                <a href="{{ route('admin.orders.show', $order->id) }}" class="hover:text-[#0F544D]">{{ $order->order_number }}</a>
                            </td>
                            <td class="py-3.5 px-3 text-[13px] font-medium text-[#1F2D2A]">{{ $order->user?->name ?? '—' }}</td>
                            <td class="py-3.5 px-3 text-[13px] text-[#4A5A55]">{{ $order->items_count }} {{ \Illuminate\Support\Str::plural('Product', $order->items_count) }}</td>
                            <td class="py-3.5 px-3 text-[13px] font-medium text-[#1F2D2A]">{{ number_format($order->total_price, 0) }}EGP</td>
                            <td class="py-3.5 px-3 text-center">
                                <span class="inline-block px-3 py-1 rounded-md text-[11px] font-medium capitalize {{ $badgeClass }}">{{ $order->status }}</span>
                            </td>
                            <td class="py-3.5 px-3 text-right text-xs space-x-3">
                                <a href="{{ route('admin.orders.show', $order->id) }}" class="text-[#4A5A55] hover:text-[#0F544D]">View</a>
                                <a href="{{ route('admin.orders.edit', $order->id) }}" class="text-[#0F544D] font-medium hover:underline">Edit</a>
                                <form method="POST" action="{{ route('admin.orders.destroy', $order->id) }}" class="inline" data-confirm-delete data-item-type="order" data-item-name="#{{ $order->order_number }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[#DC2626] hover:underline">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-xs text-[#64736E]">No orders found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div>{{ $orders->links() }}</div>
@endsection
