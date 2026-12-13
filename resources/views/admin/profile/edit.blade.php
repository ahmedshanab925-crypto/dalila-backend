@extends('layouts.admin')

@section('title', 'Profile — DALILA Scarves Admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="font-serif text-2xl font-bold tracking-wide text-[#1F2D2A]">Admin Profile</h1>
            <p class="text-xs text-[#64736E] mt-0.5">Manage your admin profile details, avatar, and cover photo.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf
        @method('PUT')

        <div class="lg:col-span-8 bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-4">
            <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Account Information</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Full Name</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Email</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Job Role</label>
                    <input type="text" name="job_role" value="{{ old('job_role', $user->job_role) }}" class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">City</label>
                    <input type="text" name="city" value="{{ old('city', $user->city) }}" class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Address</label>
                    <input type="text" name="address" value="{{ old('address', $user->address) }}" class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">New Password (optional)</label>
                    <input type="password" name="password" class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Confirm Password</label>
                    <input type="password" name="password_confirmation" class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                </div>
            </div>
        </div>

        <div class="lg:col-span-4 space-y-5">
            <div class="bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-4">
                <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Profile Media</h2>
                <div>
                    @php
                        $hasAv = $user->avatar && (
                            str_starts_with($user->avatar, 'http://')
                            || str_starts_with($user->avatar, 'https://')
                            || file_exists(public_path($user->avatar))
                        );
                    @endphp
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Avatar</label>
                    <img id="avatarPreview" src="{{ $hasAv ? $user->avatar_url : '' }}" alt="Avatar" class="mb-2.5 h-20 w-20 rounded-full object-cover border-2 border-[#BFE0CF] {{ $hasAv ? '' : 'hidden' }}">
                    <input type="file" name="avatar" accept="image/*" data-preview="avatarPreview" class="block w-full text-xs text-[#4A5A55]">
                </div>
                <div>
                    @php $hasCov = $user->cover_photo && file_exists(public_path($user->cover_photo)); @endphp
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Cover Photo</label>
                    <img id="coverPreview" src="{{ $hasCov ? asset($user->cover_photo) : '' }}" alt="Cover" class="mb-2.5 h-24 w-full rounded-xl object-cover border border-[#E3DFD7] {{ $hasCov ? '' : 'hidden' }}">
                    <input type="file" name="cover_photo" accept="image/*" data-preview="coverPreview" class="block w-full text-xs text-[#4A5A55]">
                </div>
            </div>

            <button type="submit" class="w-full px-5 py-3 rounded-full bg-[#0F544D] hover:bg-[#0A3F39] text-white text-xs font-semibold shadow-[0_8px_18px_-4px_rgba(15,84,77,0.3)] transition">
                Save Profile
            </button>
        </div>
    </form>
@endsection
