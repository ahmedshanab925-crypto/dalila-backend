<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(): View
    {
        $notifications = Notification::with(['user:id,name,email', 'order:id,order_number'])->latest()->paginate(20);

        return view('admin.notifications.index', compact('notifications'));
    }

    public function create(): View
    {
        $users = User::orderBy('name')->get();
        $orders = Order::latest()->get();

        return view('admin.notifications.create', compact('users', 'orders'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'order_id' => ['nullable', 'exists:orders,id'],
            'type' => ['required', Rule::in(['confirmed', 'processed', 'shipped', 'delivered', 'system'])],
            'title' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string'],
            'is_read' => ['sometimes', 'boolean'],
        ]);

        $validated['is_read'] = $request->boolean('is_read');

        Notification::create($validated);
        $this->invalidateResourceCache('notifications', 'dashboard');

        return redirect()->route('admin.notifications.index')->with('success', 'Notification created successfully.');
    }

    public function show(int|string $id): View
    {
        $notification = Notification::with(['user:id,name,email', 'order:id,order_number'])->findOrFail($id);

        return view('admin.notifications.show', compact('notification'));
    }

    public function edit(int|string $id): View
    {
        $notification = Notification::findOrFail($id);
        $users = User::orderBy('name')->get();
        $orders = Order::latest()->get();

        return view('admin.notifications.edit', compact('notification', 'users', 'orders'));
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        $notification = Notification::findOrFail($id);

        if ($request->has('toggle_read_only')) {
            $notification->update(['is_read' => $request->boolean('is_read', true)]);
        } else {
            $validated = $request->validate([
                'user_id' => ['required', 'exists:users,id'],
                'order_id' => ['nullable', 'exists:orders,id'],
                'type' => ['required', Rule::in(['confirmed', 'processed', 'shipped', 'delivered', 'system'])],
                'title' => ['required', 'string', 'max:255'],
                'message' => ['required', 'string'],
                'is_read' => ['sometimes', 'boolean'],
            ]);
            $validated['is_read'] = $request->boolean('is_read');
            $notification->update($validated);
        }

        $this->invalidateResourceCache('notifications', 'dashboard');

        return redirect()->route('admin.notifications.index')->with('success', 'Notification updated successfully.');
    }

    public function destroy(int|string $id): RedirectResponse
    {
        $notification = Notification::findOrFail($id);
        $notification->delete();
        $this->invalidateResourceCache('notifications', 'dashboard');

        return redirect()->route('admin.notifications.index')->with('success', 'Notification deleted successfully.');
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        Notification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $this->invalidateResourceCache('notifications', 'dashboard');

        return redirect()->route('admin.notifications.index')->with('success', 'All notifications marked as read.');
    }
}
