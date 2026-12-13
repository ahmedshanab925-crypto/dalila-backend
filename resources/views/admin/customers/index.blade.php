@extends('layouts.admin')

@section('title', 'Users & Customers — DALILA Scarves Admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="font-serif text-2xl font-bold tracking-wide text-[#1F2D2A]">Users &amp; Customers</h1>
            <p class="text-xs text-[#64736E] mt-0.5">Manage storefront customer accounts, administrator roles, and active statuses.</p>
        </div>
        <a href="{{ route('admin.customers.create') }}"
           class="px-5 py-2.5 rounded-full bg-[#0F544D] hover:bg-[#0A3F39] text-white text-xs font-semibold shadow-[0_8px_18px_-4px_rgba(15,84,77,0.3)] transition">
            + Add User
        </a>
    </div>

    <!-- Role Filter & Quick Filter Bar -->
    <div class="bg-white rounded-2xl border border-[#E3DFD7] shadow-sm px-4 py-3 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2 text-xs font-medium">
            <a href="{{ route('admin.customers.index', array_filter(['search' => $search])) }}"
               class="px-3.5 py-1.5 rounded-full transition {{ !$roleFilter ? 'bg-[#0F544D] text-white shadow-sm' : 'bg-[#F3EFE8] text-[#4A5A55] hover:bg-[#DFEDE6] hover:text-[#0F544D]' }}">
                All Users ({{ $counts['all'] }})
            </a>
            <a href="{{ route('admin.customers.index', array_filter(['role' => 'customer', 'search' => $search])) }}"
               class="px-3.5 py-1.5 rounded-full transition {{ $roleFilter === 'customer' ? 'bg-[#0F544D] text-white shadow-sm' : 'bg-[#F3EFE8] text-[#4A5A55] hover:bg-[#DFEDE6] hover:text-[#0F544D]' }}">
                Customers ({{ $counts['customers'] }})
            </a>
            <a href="{{ route('admin.customers.index', array_filter(['role' => 'admin', 'search' => $search])) }}"
               class="px-3.5 py-1.5 rounded-full transition {{ $roleFilter === 'admin' ? 'bg-[#0F544D] text-white shadow-sm' : 'bg-[#F3EFE8] text-[#4A5A55] hover:bg-[#DFEDE6] hover:text-[#0F544D]' }}">
                Admins ({{ $counts['admins'] }})
            </a>
        </div>

        <form method="GET" action="{{ route('admin.customers.index') }}" class="flex items-center gap-2">
            @if ($roleFilter)
                <input type="hidden" name="role" value="{{ $roleFilter }}">
            @endif
            <input type="search" name="search" value="{{ $search }}" placeholder="Filter by name, email, city..."
                   class="w-56 rounded-full border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-1.5 text-xs text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:outline-none">
            <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[#F3EFE8] hover:bg-[#DFEDE6] text-xs font-semibold text-[#0F544D] transition">
                Filter
            </button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.04)] p-5">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="bg-[#F3EFE8] text-xs font-medium text-[#64736E]">
                        <th class="py-2.5 px-3 rounded-l-lg">User</th>
                        <th class="py-2.5 px-3">Contact &amp; City</th>
                        <th class="py-2.5 px-3">Orders</th>
                        <th class="py-2.5 px-3 text-center">Role</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 rounded-r-lg text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EFECE4]">
                    @forelse ($customers as $customer)
                        @php $isSelf = (int) $customer->id === (int) auth()->id(); @endphp
                        <tr class="hover:bg-[#FAF7F2] transition">
                            <td class="py-3 px-3">
                                <div class="flex items-center gap-3">
                                    @include('admin.partials.thumb', [
                                        'path' => $customer->avatar,
                                        'alt' => $customer->name,
                                        'initial' => $customer->name,
                                        'size' => 'w-10 h-10',
                                        'round' => true,
                                    ])
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('admin.customers.show', $customer->id) }}" class="text-[13px] font-semibold text-[#1F2D2A] hover:text-[#0F544D]">
                                                {{ $customer->name }}
                                            </a>
                                            @if ($isSelf)
                                                <span class="px-2 py-0.5 rounded-full bg-[#DFEDE6] text-[#0F544D] text-[10px] font-bold uppercase tracking-wider">You</span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-[#87948F]">{{ $customer->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-3">
                                <div class="text-[12.5px] text-[#1F2D2A]">{{ $customer->phone ?? '—' }}</div>
                                <div class="text-[11px] text-[#64736E]">{{ $customer->city ?? '—' }}</div>
                            </td>
                            <td class="py-3 px-3 text-[13px] font-semibold text-[#1F2D2A]">{{ $customer->orders_count }}</td>
                            <td class="py-3 px-3 text-center">
                                @if ($isSelf)
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-semibold bg-[#0F544D] text-white">
                                        Admin
                                    </span>
                                @else
                                    <form method="POST" action="{{ route('admin.customers.toggleRole', $customer->id) }}" class="inline-flex items-center gap-1.5">
                                        @csrf
                                        @method('PATCH')
                                        <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-semibold capitalize {{ $customer->role === 'admin' ? 'bg-[#0F544D] text-white' : 'bg-[#F3EFE8] text-[#4A5A55]' }}">
                                            {{ $customer->role }}
                                        </span>
                                        <button type="submit"
                                                title="{{ $customer->role === 'admin' ? 'Demote to Customer' : 'Promote to Admin' }}"
                                                class="px-2 py-1 rounded-lg border border-[#E3DFD7] bg-white hover:border-[#0F544D] text-[10.5px] font-semibold text-[#0F544D] transition">
                                            {{ $customer->role === 'admin' ? 'Demote' : 'Promote' }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-center">
                                @if ($isSelf)
                                    <span class="inline-block px-3 py-1 rounded-full text-[11px] font-medium bg-[#E7F6EC] text-[#15803D]">
                                        Active
                                    </span>
                                @else
                                    <form method="POST" action="{{ route('admin.customers.toggleStatus', $customer->id) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                title="Toggle account status"
                                                class="inline-block px-3 py-1 rounded-full text-[11px] font-semibold transition {{ $customer->is_active ? 'bg-[#E7F6EC] text-[#15803D] hover:bg-[#DCFCE7]' : 'bg-[#FDECEC] text-[#DC2626] hover:bg-[#FEE2E2]' }}">
                                            {{ $customer->is_active ? 'Active' : 'Inactive' }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right text-xs space-x-3 whitespace-nowrap">
                                <a href="{{ route('admin.customers.show', $customer->id) }}" class="text-[#4A5A55] hover:text-[#0F544D] font-medium">View</a>
                                <a href="{{ route('admin.customers.edit', $customer->id) }}" class="text-[#0F544D] font-semibold hover:underline">Edit</a>
                                @if ($isSelf)
                                    <span class="text-[#87948F] cursor-not-allowed" title="Cannot delete your own account">Protected</span>
                                @else
                                    <form method="POST"
                                          action="{{ route('admin.customers.destroy', $customer->id) }}"
                                          class="inline"
                                          data-confirm-delete
                                          data-item-type="user account"
                                          data-item-name="{{ $customer->name }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-[#DC2626] hover:underline font-medium">Delete</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-xs text-[#64736E]">No users found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div>{{ $customers->links() }}</div>
@endsection
