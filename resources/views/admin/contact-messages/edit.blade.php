@extends('layouts.admin')

@section('title', 'Edit Contact Message — DALILA Scarves Admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="font-serif text-2xl font-bold tracking-wide text-[#1F2D2A]">Edit Contact Message</h1>
            <p class="text-xs text-[#64736E] mt-0.5">From: {{ $contactMessage->name }}</p>
        </div>
        <a href="{{ route('admin.contact-messages.index') }}" class="px-4 py-2 rounded-xl border border-[#E3DFD7] bg-white hover:border-[#0F544D] text-xs font-medium text-[#4A5A55] hover:text-[#0F544D] transition">
            &larr; Back to Messages
        </a>
    </div>

    <form method="POST" action="{{ route('admin.contact-messages.update', $contactMessage->id) }}" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf
        @method('PUT')

        <div class="lg:col-span-8 bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-4">
            <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Sender &amp; Inquiry</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Name *</label>
                    <input type="text" name="name" value="{{ old('name', $contactMessage->name) }}" required class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Email *</label>
                    <input type="email" name="email" value="{{ old('email', $contactMessage->email) }}" required class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $contactMessage->phone) }}" class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Subject</label>
                    <input type="text" name="subject" value="{{ old('subject', $contactMessage->subject) }}" class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#2C4A44] mb-1.5">Message *</label>
                <textarea name="message" rows="4" required class="w-full rounded-xl border border-[#E3DFD7] bg-[#FAF7F2] px-3.5 py-2.5 text-sm text-[#1F2D2A] focus:bg-white focus:border-[#0F544D] focus:ring-2 focus:ring-[#BFE0CF]/65 focus:outline-none transition">{{ old('message', $contactMessage->message) }}</textarea>
            </div>
        </div>

        <div class="lg:col-span-4 space-y-5">
            <div class="bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 space-y-3">
                <h2 class="text-sm font-semibold text-[#1F2D2A] pb-3 border-b border-[#EFECE4]">Inbox Status</h2>
                <label class="flex items-center justify-between p-3 rounded-xl bg-[#FAF7F2] border border-[#E3DFD7] cursor-pointer">
                    <span class="text-xs font-semibold text-[#2C4A44]">Marked as read</span>
                    <input type="checkbox" name="is_read" value="1" {{ old('is_read', $contactMessage->is_read) ? 'checked' : '' }} class="rounded border-[#D2CBC0] text-[#0F544D]">
                </label>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="flex-1 px-5 py-3 rounded-full bg-[#0F544D] hover:bg-[#0A3F39] text-white text-xs font-semibold shadow-[0_8px_18px_-4px_rgba(15,84,77,0.3)] transition">
                    Update Message
                </button>
                <a href="{{ route('admin.contact-messages.index') }}" class="px-5 py-3 rounded-full border border-[#E3DFD7] bg-white hover:bg-[#F3EFE8] text-xs font-semibold text-[#4A5A55] transition">
                    Back
                </a>
            </div>
        </div>
    </form>
@endsection
