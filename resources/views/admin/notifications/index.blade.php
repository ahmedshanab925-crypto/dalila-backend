@extends('layouts.admin')

@section('title', 'Notifications — DALILA Scarves Admin')

@section('content')
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-semibold text-[#1F2D2A]">Notifications</h1>
            <p class="text-xs text-[#64736E] mt-0.5">System alerts and order lifecycle notifications.</p>
        </div>
        <div class="flex items-center gap-2">
            <form method="POST" action="{{ route('admin.notifications.markAllAsRead') }}">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-lg border border-[#E3DFD7] bg-white text-xs font-medium text-[#2C4A44] hover:bg-[#F3EFE8]">
                    Mark All Read
                </button>
            </form>
            <a href="{{ route('admin.notifications.create') }}" class="px-4 py-2.5 rounded-lg bg-[#0F544D] hover:bg-[#0A3F39] text-white text-xs font-medium shadow-sm transition">
                + Send Notification
            </a>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-[#E3DFD7] shadow-sm p-5">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="bg-[#F3EFE8] text-xs font-medium text-[#64736E]">
                        <th class="py-2.5 px-3 rounded-l-lg">Notification</th>
                        <th class="py-2.5 px-3">Recipient</th>
                        <th class="py-2.5 px-3">Type</th>
                        <th class="py-2.5 px-3 text-center">State</th>
                        <th class="py-2.5 px-3 rounded-r-lg text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EFECE4]">
                    @forelse ($notifications as $notification)
                        <tr class="hover:bg-[#FAF7F2] transition {{ $notification->is_read ? '' : 'bg-[#DFEDE6]/40' }}">
                            <td class="py-3 px-3">
                                <a href="{{ route('admin.notifications.show', $notification->id) }}" class="text-[13px] font-medium text-[#1F2D2A] hover:text-[#0F544D]">
                                    {{ $notification->title }}
                                </a>
                                <div class="text-[11px] text-[#64736E] truncate max-w-md">{{ $notification->message }}</div>
                            </td>
                            <td class="py-3 px-3 text-[13px] text-[#4A5A55]">{{ $notification->user?->name ?? '—' }}</td>
                            <td class="py-3 px-3 text-[13px] capitalize text-[#4A5A55]">{{ $notification->type }}</td>
                            <td class="py-3 px-3 text-center">
                                <span class="inline-block px-3 py-1 rounded-md text-[11px] font-medium {{ $notification->is_read ? 'bg-[#EFECE4] text-[#4A5A55]' : 'bg-[#0F544D] text-white' }}">
                                    {{ $notification->is_read ? 'Read' : 'Unread' }}
                                </span>
                            </td>
                            <td class="py-3 px-3 text-right text-xs space-x-3">
                                <a href="{{ route('admin.notifications.show', $notification->id) }}" class="text-[#4A5A55] hover:text-[#0F544D]">View</a>
                                <a href="{{ route('admin.notifications.edit', $notification->id) }}" class="text-[#0F544D] font-medium hover:underline">Edit</a>
                                <form method="POST" action="{{ route('admin.notifications.destroy', $notification->id) }}" class="inline" data-confirm-delete data-item-type="notification" data-item-name="{{ $notification->title }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[#DC2626] hover:underline">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-xs text-[#64736E]">No notifications found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div>{{ $notifications->links() }}</div>
@endsection
