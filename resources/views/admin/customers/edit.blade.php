@extends('layouts.admin')

@section('title', 'Edit ' . $customer->name . ' — DALILA Scarves Admin')

@section('content')
    @php $isSelf = (int) $customer->id === (int) auth()->id(); @endphp

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="font-serif text-2xl font-bold tracking-wide text-[#1F2D2A]">Edit User: {{ $customer->name }}</h1>
            <p class="text-xs text-[#64736E] mt-0.5">{{ $customer->email }} &bull; Current Role: <span class="font-semibold text-[#0F544D] capitalize">{{ $customer->role }}</span></p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.customers.show', $customer->id) }}" class="px-4 py-2 rounded-xl border border-[#E3DFD7] bg-white hover:border-[#0F544D] text-xs font-medium text-[#4A5A55] hover:text-[#0F544D] transition">
                View Profile
            </a>
            <a href="{{ route('admin.customers.index') }}" class="px-4 py-2 rounded-xl border border-[#E3DFD7] bg-white hover:border-[#0F544D] text-xs font-medium text-[#4A5A55] hover:text-[#0F544D] transition">
                &larr; Back to Users
            </a>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.customers.update', $customer->id) }}" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf
        @method('PUT')

        <!-- Left Column: Account Details -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-5">
            <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Personal &amp; Contact Information</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Full Name *</label>
                    <input type="text" name="name" value="{{ old('name', $customer->name) }}" required
                           class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Email Address *</label>
                    <input type="email" name="email" value="{{ old('email', $customer->email) }}" required
                           class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $customer->phone) }}"
                           class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">New Password (optional)</label>
                    <input type="password" name="password" placeholder="Leave blank to keep current"
                           class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">City</label>
                    <input type="text" name="city" value="{{ old('city', $customer->city) }}"
                           class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Address</label>
                    <input type="text" name="address" value="{{ old('address', $customer->address) }}"
                           class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                </div>
            </div>
        </div>

        <!-- Right Column: Role, Status & Avatar -->
        <div class="lg:col-span-4 space-y-5">
            <div class="bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-4">
                <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Permissions &amp; Status</h2>

                @if ($isSelf)
                    <div class="rounded-xl bg-[#DFEDE6] border border-[#BFE0CF] px-3.5 py-2.5 text-[11.5px] font-medium text-[#0F544D]">
                        Safety guard active: you cannot demote or deactivate your own logged-in admin account.
                    </div>
                @endif

                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Account Role</label>
                    @if ($isSelf)
                        <input type="hidden" name="role" value="admin">
                        <div class="w-full rounded-xl border border-[#E3DFD7] bg-[#F3EFE8] px-3.5 py-2.5 text-sm font-semibold text-[#0F544D]">
                            Admin (Locked for current session)
                        </div>
                    @else
                        <select name="role"
                                class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                            <option value="customer" {{ old('role', $customer->role) === 'customer' ? 'selected' : '' }}>Customer</option>
                            <option value="admin" {{ old('role', $customer->role) === 'admin' ? 'selected' : '' }}>Admin</option>
                        </select>
                    @endif
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Job Title (optional)</label>
                    <input type="text" name="job_role" value="{{ old('job_role', $customer->job_role) }}"
                           class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                </div>

                @if ($isSelf)
                    <input type="hidden" name="is_active" value="1">
                    <div class="flex items-center justify-between p-3 rounded-xl bg-[#E7F6EC] border border-[#BBF7D0]">
                        <span class="text-xs font-semibold text-[#15803D]">Active Account</span>
                        <span class="text-[11px] font-bold text-[#15803D]">Always On</span>
                    </div>
                @else
                    <label class="flex items-center justify-between p-3 rounded-xl bg-[#FAF7F2] border border-[#E3DFD7] cursor-pointer">
                        <span class="text-xs font-semibold text-[#2C4A44]">Active Account</span>
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $customer->is_active) ? 'checked' : '' }} class="rounded border-[#D2CBC0] text-[#0F544D] focus:ring-[#0F544D]">
                    </label>
                @endif
            </div>

            <div class="bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-4">
                <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Profile Avatar</h2>
                @php $hasAvatar = $customer->avatar && file_exists(public_path($customer->avatar)); @endphp
                <input type="file" name="avatar" accept="image/*" data-preview="custEditAvatar" class="block w-full text-xs text-[#4A5A55]">
                <img id="custEditAvatar" src="{{ $hasAvatar ? asset($customer->avatar) : '' }}" alt="{{ $customer->name }}" class="h-24 w-24 rounded-full object-cover border-2 border-[#BFE0CF] {{ $hasAvatar ? '' : 'hidden' }}">
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="flex-1 px-5 py-3 rounded-full bg-[#0F544D] hover:bg-[#0A3F39] text-white text-xs font-semibold shadow-[0_8px_18px_-4px_rgba(15,84,77,0.3)] transition">
                    Save Changes
                </button>
                <a href="{{ route('admin.customers.index') }}" class="px-5 py-3 rounded-full border border-[#E3DFD7] bg-white hover:bg-[#F3EFE8] text-xs font-semibold text-[#4A5A55] transition">
                    Back
                </a>
            </div>
        </div>
    </form>
@endsection
