<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\API\BaseApiController;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NotificationController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $suffix = 'admin_index:'.md5(json_encode($request->query()));

        $notifications = $this->rememberResource('notifications', $suffix, function () use ($request) {
            $query = Notification::with(['user:id,name,email', 'order:id,order_number,status,total_price']);

            if ($request->filled('user_id')) {
                $query->where('user_id', $request->integer('user_id'));
            }

            if ($request->filled('is_read')) {
                $query->where('is_read', filter_var($request->input('is_read'), FILTER_VALIDATE_BOOLEAN));
            }

            if ($request->filled('type')) {
                $query->where('type', $request->input('type'));
            }

            return $query->latest()->get();
        }, 10);

        return $this->successResponse($notifications, 'Notifications retrieved successfully', 200);
    }

    public function show(int|string $id): JsonResponse
    {
        $notification = $this->rememberResource('notifications', "admin_show:{$id}", function () use ($id) {
            return Notification::with(['user:id,name,email', 'order:id,order_number,status,total_price'])->find($id);
        }, 10);

        if (! $notification) {
            return $this->errorResponse('Notification not found.', 404);
        }

        return $this->successResponse($notification, 'Notification retrieved successfully', 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'order_id' => ['nullable', 'exists:orders,id'],
            'type' => ['required', Rule::in(['confirmed', 'processed', 'shipped', 'delivered', 'system'])],
            'title' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string'],
            'is_read' => ['sometimes', 'boolean'],
        ]);

        $notification = Notification::create($validated);
        $this->invalidateResourceCache('notifications', 'dashboard');

        return $this->successResponse(
            $notification->fresh(['user:id,name,email', 'order:id,order_number,status,total_price']),
            'Notification created successfully',
            201
        );
    }

    public function update(Request $request, int|string $id): JsonResponse
    {
        $notification = Notification::find($id);

        if (! $notification) {
            return $this->errorResponse('Notification not found.', 404);
        }

        $validated = $request->validate([
            'type' => ['sometimes', Rule::in(['confirmed', 'processed', 'shipped', 'delivered', 'system'])],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'message' => ['sometimes', 'required', 'string'],
            'is_read' => ['sometimes', 'boolean'],
        ]);

        $notification->update($validated);
        $this->invalidateResourceCache('notifications', 'dashboard');

        return $this->successResponse($notification->fresh(), 'Notification updated successfully', 200);
    }

    public function destroy(int|string $id): JsonResponse
    {
        $notification = Notification::find($id);

        if (! $notification) {
            return $this->errorResponse('Notification not found.', 404);
        }

        $notification->delete();
        $this->invalidateResourceCache('notifications', 'dashboard');

        return $this->messageResponse('Notification deleted successfully', 200);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        Notification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $this->invalidateResourceCache('notifications', 'dashboard');

        return $this->messageResponse('All admin notifications marked as read', 200);
    }
}
