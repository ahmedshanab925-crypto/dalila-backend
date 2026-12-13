@extends('layouts.admin')

@section('title', $customer->name . ' — DALILA Scarves Admin')

@section('content')
    @php $isSelf = (int) $customer->id === (int) auth()->id(); @endphp

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            @include('admin.partials.thumb', [
                'path' => $customer->avatar,
                'alt' => $customer->name,
                'initial' => $customer->name,
                'size' => 'w-16 h-16',
                'round' => true,
            ])
            <div>
                <div class="flex items-center gap-2.5">
                    <h1 class="font-serif text-2xl font-bold tracking-wide text-[#1F2D2A]">{{ $customer->name }}</h1>
                    <span class="px-3 py-0.5 rounded-full text-[11px] font-semibold capitalize {{ $customer->role === 'admin' ? 'bg-[#0F544D] text-white' : 'bg-[#DFEDE6] text-[#0F544D]' }}">
                        {{ $customer->role }}
                    </span>
                    <span class="px-3 py-0.5 rounded-full text-[11px] font-semibold {{ $customer->is_active ? 'bg-[#E7F6EC] text-[#15803D]' : 'bg-[#FDECEC] text-[#DC2626]' }}">
                        {{ $customer->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>
                <p class="text-xs text-[#64736E] mt-1">{{ $customer->email }} &bull; {{ $customer->phone ?? 'No phone' }}</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if (!$isSelf)
                <form method="POST" action="{{ route('admin.customers.toggleRole', $customer->id) }}" class="inline">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="px-4 py-2 rounded-full border border-[#0F544D]/30 bg-[#DFEDE6]/60 hover:bg-[#DFEDE6] text-xs font-semibold text-[#0F544D] transition">
                        {{ $customer->role === 'admin' ? 'Demote to Customer' : 'Promote to Admin' }}
                    </button>
                </form>
            @endif
            <a href="{{ route('admin.customers.edit', $customer->id) }}" class="px-5 py-2 rounded-full bg-[#0F544D] hover:bg-[#0A3F39] text-white text-xs font-semibold shadow-sm transition">
                Edit User
            </a>
            <a href="{{ route('admin.customers.index') }}" class="px-4 py-2 rounded-full border border-[#E3DFD7] bg-white hover:bg-[#F3EFE8] text-xs font-medium text-[#4A5A55] transition">
                &larr; Back
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left: Profile Metadata -->
        <div class="lg:col-span-4 bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-4">
            <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Account Summary</h2>
            <dl class="space-y-3 text-xs">
                <div class="flex justify-between gap-2">
                    <dt class="text-[#64736E]">City</dt>
                    <dd class="font-semibold text-[#1F2D2A]">{{ $customer->city ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-[#64736E]">Address</dt>
                    <dd class="font-semibold text-[#1F2D2A] text-right">{{ $customer->address ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-[#64736E]">Job Role</dt>
                    <dd class="font-semibold text-[#1F2D2A]">{{ $customer->job_role ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-[#64736E]">Total Orders</dt>
                    <dd class="font-semibold text-[#0F544D]">{{ $customer->orders->count() }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-[#64736E]">Last Login</dt>
                    <dd class="font-semibold text-[#1F2D2A]">{{ $customer->last_login_at?->diffForHumans() ?? 'Never' }}</dd>
                </div>
            </dl>
        </div>

        <!-- Right: Order History -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6">
            <h2 class="text-sm font-semibold text-[#1F2D2A] mb-4">Order History ({{ $customer->orders->count() }})</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="bg-[#F3EFE8] text-xs font-medium text-[#64736E]">
                            <th class="py-2.5 px-3 rounded-l-lg">Order</th>
                            <th class="py-2.5 px-3">Date</th>
                            <th class="py-2.5 px-3">Total</th>
                            <th class="py-2.5 px-3 rounded-r-lg text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFECE4]">
                        @forelse ($customer->orders as $order)
                            <tr class="hover:bg-[#FAF7F2] transition">
                                <td class="py-3 px-3"><a href="{{ route('admin.orders.show', $order->id) }}" class="text-[#0F544D] font-semibold hover:underline">#{{ $order->order_number }}</a></td>
                                <td class="py-3 px-3 text-xs text-[#64736E]">{{ $order->created_at?->format('M d, Y') }}</td>
                                <td class="py-3 px-3 font-medium">{{ number_format($order->total_price, 0) }} EGP</td>
                                <td class="py-3 px-3 text-center capitalize text-xs">{{ $order->status }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-8 text-center text-xs text-[#64736E]">No orders placed yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
