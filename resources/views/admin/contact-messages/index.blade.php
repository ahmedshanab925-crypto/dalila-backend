@extends('layouts.admin')

@section('title', 'Contact Messages — DALILA Scarves Admin')

@section('content')
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-semibold text-[#1F2D2A]">Contact Messages Inbox</h1>
            <p class="text-xs text-[#64736E] mt-0.5">Customer inquiries submitted from the storefront Contact Us page.</p>
        </div>
        <a href="{{ route('admin.contact-messages.create') }}" class="px-4 py-2.5 rounded-lg bg-[#0F544D] hover:bg-[#0A3F39] text-white text-xs font-medium shadow-sm transition">
            + Log Message
        </a>
    </div>

    <div class="bg-white rounded-xl border border-[#E3DFD7] shadow-sm p-5">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="bg-[#F3EFE8] text-xs font-medium text-[#64736E]">
                        <th class="py-2.5 px-3 rounded-l-lg">Sender</th>
                        <th class="py-2.5 px-3">Subject</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 rounded-r-lg text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EFECE4]">
                    @forelse ($messages as $msg)
                        <tr class="hover:bg-[#FAF7F2] transition {{ $msg->is_read ? '' : 'bg-[#DFEDE6]/40' }}">
                            <td class="py-3 px-3">
                                <a href="{{ route('admin.contact-messages.show', $msg->id) }}" class="text-[13px] font-medium text-[#1F2D2A] hover:text-[#0F544D]">
                                    {{ $msg->name }}
                                </a>
                                <div class="text-[11px] text-[#87948F]">{{ $msg->email }} {{ $msg->phone ? "• {$msg->phone}" : '' }}</div>
                            </td>
                            <td class="py-3 px-3 text-[13px] text-[#4A5A55]">{{ $msg->subject ?? 'General Inquiry' }}</td>
                            <td class="py-3 px-3 text-center">
                                <span class="inline-block px-3 py-1 rounded-md text-[11px] font-medium {{ $msg->is_read ? 'bg-[#EFECE4] text-[#4A5A55]' : 'bg-[#0F544D] text-white' }}">
                                    {{ $msg->is_read ? 'Read' : 'Unread' }}
                                </span>
                            </td>
                            <td class="py-3 px-3 text-right text-xs space-x-3">
                                <a href="{{ route('admin.contact-messages.show', $msg->id) }}" class="text-[#4A5A55] hover:text-[#0F544D]">View</a>
                                <a href="{{ route('admin.contact-messages.edit', $msg->id) }}" class="text-[#0F544D] font-medium hover:underline">Edit</a>
                                <form method="POST" action="{{ route('admin.contact-messages.destroy', $msg->id) }}" class="inline" data-confirm-delete data-item-type="message" data-item-name="{{ $msg->name }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[#DC2626] hover:underline">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-8 text-center text-xs text-[#64736E]">No contact messages found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div>{{ $messages->links() }}</div>
@endsection
