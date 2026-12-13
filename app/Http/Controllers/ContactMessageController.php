<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactMessageController extends Controller
{
    public function index(): View
    {
        $messages = ContactMessage::latest()->paginate(15);

        return view('admin.contact-messages.index', compact('messages'));
    }

    public function create(): View
    {
        return view('admin.contact-messages.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string'],
            'is_read' => ['sometimes', 'boolean'],
        ]);

        $validated['is_read'] = $request->boolean('is_read');

        ContactMessage::create($validated);
        $this->invalidateResourceCache('contact_messages', 'dashboard');

        return redirect()->route('admin.contact-messages.index')->with('success', 'Contact message created successfully.');
    }

    public function show(int|string $id): View
    {
        $contactMessage = ContactMessage::findOrFail($id);

        return view('admin.contact-messages.show', compact('contactMessage'));
    }

    public function edit(int|string $id): View
    {
        $contactMessage = ContactMessage::findOrFail($id);

        return view('admin.contact-messages.edit', compact('contactMessage'));
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        $contactMessage = ContactMessage::findOrFail($id);

        if ($request->has('toggle_read_only')) {
            $contactMessage->update(['is_read' => $request->boolean('is_read', true)]);
        } else {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'phone' => ['nullable', 'string', 'max:30'],
                'subject' => ['nullable', 'string', 'max:255'],
                'message' => ['required', 'string'],
                'is_read' => ['sometimes', 'boolean'],
            ]);
            $validated['is_read'] = $request->boolean('is_read');
            $contactMessage->update($validated);
        }

        $this->invalidateResourceCache('contact_messages', 'dashboard');

        return redirect()->route('admin.contact-messages.index')->with('success', 'Message updated successfully.');
    }

    public function destroy(int|string $id): RedirectResponse
    {
        $contactMessage = ContactMessage::findOrFail($id);
        $contactMessage->delete();
        $this->invalidateResourceCache('contact_messages', 'dashboard');

        return redirect()->route('admin.contact-messages.index')->with('success', 'Message deleted successfully.');
    }
}
