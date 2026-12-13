@extends('layouts.admin')

@section('title', 'Send Notification — DALILA Scarves Admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="font-serif text-2xl font-bold tracking-wide text-[#1F2D2A]">Create Notification</h1>
            <p class="text-xs text-[#64736E] mt-0.5">Send a targeted alert to a user or administrator.</p>
        </div>
        <a href="{{ route('admin.notifications.index') }}" class="px-4 py-2 rounded-xl border border-[#E3DFD7] bg-white hover:border-[#0F544D] text-xs font-medium text-[#4A5A55] hover:text-[#0F544D] transition">
            &larr; Back to Notifications
        </a>
    </div>

    <form method="POST" action="{{ route('admin.notifications.store') }}" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf

        <div class="lg:col-span-8 bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-4">
            <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Message Content</h2>

            <div>
                <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Title *</label>
                <input type="text" name="title" value="{{ old('title') }}" required class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Message *</label>
                <textarea name="message" rows="4" required class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">{{ old('message') }}</textarea>
            </div>
        </div>

        <div class="lg:col-span-4 space-y-5">
            <div class="bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-4">
                <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Target &amp; Classification</h2>

                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Recipient User *</label>
                    <select name="user_id" required class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" {{ old('user_id') == $user->id ? 'selected' : '' }}>{{ $user->name }} ({{ $user->role }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Related Order (optional)</label>
                    <select name="order_id" class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                        <option value="">None</option>
                        @foreach ($orders as $order)
                            <option value="{{ $order->id }}" {{ old('order_id') == $order->id ? 'selected' : '' }}>#{{ $order->order_number }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Type *</label>
                    <select name="type" class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                        @foreach (['confirmed', 'processed', 'shipped', 'delivered', 'system'] as $type)
                            <option value="{{ $type }}" {{ old('type', 'system') === $type ? 'selected' : '' }}>{{ ucfirst($type) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="flex-1 px-5 py-3 rounded-full bg-[#0F544D] hover:bg-[#0A3F39] text-white text-xs font-semibold shadow-[0_8px_18px_-4px_rgba(15,84,77,0.3)] transition">
                    Send Notification
                </button>
                <a href="{{ route('admin.notifications.index') }}" class="px-5 py-3 rounded-full border border-[#E3DFD7] bg-white hover:bg-[#F3EFE8] text-xs font-semibold text-[#4A5A55] transition">
                    Cancel
                </a>
            </div>
        </div>
    </form>
@endsection
