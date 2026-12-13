<?php

namespace App\Http\Controllers\API;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends BaseApiController
{
    /**
     * List the authenticated customer's notifications (cached).
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $suffix = "store_index:user:{$user->id}:".md5(json_encode($request->query()));

        $notifications = $this->rememberResource('notifications', $suffix, function () use ($request, $user) {
            $query = Notification::with('order:id,order_number,status,total_price')
                ->where('user_id', $user->id);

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

    /**
     * Show a single notification owned by the authenticated customer.
     */
    public function show(Request $request, int|string $id): JsonResponse
    {
        $notification = $this->rememberResource('notifications', "store_show:{$id}", function () use ($id) {
            return Notification::with('order:id,order_number,status,total_price')->find($id);
        }, 10);

        if (! $notification) {
            return $this->errorResponse('Notification not found.', 404);
        }

        if ((int) data_get($notification, 'user_id') !== (int) $request->user()->id) {
            return $this->errorResponse('Forbidden. You do not own this notification.', 403);
        }

        return $this->successResponse($notification, 'Notification retrieved successfully', 200);
    }

    /**
     * Mark a single notification as read/unread.
     */
    public function update(Request $request, int|string $id): JsonResponse
    {
        $notification = Notification::find($id);

        if (! $notification) {
            return $this->errorResponse('Notification not found.', 404);
        }

        if ((int) data_get($notification, 'user_id') !== (int) $request->user()->id) {
            return $this->errorResponse('Forbidden. You do not own this notification.', 403);
        }

        $validated = $request->validate([
            'is_read' => ['required', 'boolean'],
        ]);

        $notification->update($validated);
        $this->invalidateResourceCache('notifications', 'dashboard');

        return $this->successResponse($notification->fresh(), 'Notification updated successfully', 200);
    }

    /**
     * Delete a notification owned by the authenticated customer.
     */
    public function destroy(Request $request, int|string $id): JsonResponse
    {
        $notification = Notification::find($id);

        if (! $notification) {
            return $this->errorResponse('Notification not found.', 404);
        }

        if ((int) data_get($notification, 'user_id') !== (int) $request->user()->id) {
            return $this->errorResponse('Forbidden. You do not own this notification.', 403);
        }

        $notification->delete();
        $this->invalidateResourceCache('notifications', 'dashboard');

        return $this->messageResponse('Notification deleted successfully', 200);
    }

    /**
     * Mark all unread notifications for the authenticated customer as read.
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        Notification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $this->invalidateResourceCache('notifications', 'dashboard');

        return $this->messageResponse('All notifications marked as read', 200);
    }
}
