@extends('layouts.admin')

@section('title', $notification->title . ' — DALILA Scarves Admin')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="font-serif text-2xl font-bold tracking-wide text-[#1F2D2A]">{{ $notification->title }}</h1>
            <p class="text-xs text-[#64736E] mt-0.5">To: {{ $notification->user?->name }} &bull; Type: {{ ucfirst($notification->type) }}</p>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('admin.notifications.edit', $notification->id) }}" class="px-5 py-2 rounded-full bg-[#0F544D] hover:bg-[#0A3F39] text-white text-xs font-semibold shadow-sm transition">
                Edit
            </a>
            <form method="POST" action="{{ route('admin.notifications.destroy', $notification->id) }}" class="inline" data-confirm-delete data-item-type="notification" data-item-name="{{ $notification->title }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-4 py-2 rounded-full border border-[#FECACA] bg-[#FDECEC] hover:bg-[#FEE2E2] text-xs font-semibold text-[#B42318] transition">
                    Delete
                </button>
            </form>
            <a href="{{ route('admin.notifications.index') }}" class="px-4 py-2 rounded-full border border-[#E3DFD7] bg-white hover:bg-[#F3EFE8] text-xs font-medium text-[#4A5A55] transition">
                &larr; Back
            </a>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-[#E3DFD7] shadow-[0_6px_24px_rgba(15,84,77,0.05)] p-6 max-w-3xl space-y-4">
        <p class="text-sm text-[#4A5A55] leading-relaxed">{{ $notification->message }}</p>
    </div>
@endsection
