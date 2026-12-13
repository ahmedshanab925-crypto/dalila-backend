<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\API\BaseApiController;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContactMessageController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $suffix = 'admin_index:'.md5(json_encode($request->query()));

        $messages = $this->rememberResource('contact_messages', $suffix, function () use ($request) {
            $query = ContactMessage::query();

            if ($request->filled('is_read')) {
                $query->where('is_read', filter_var($request->input('is_read'), FILTER_VALIDATE_BOOLEAN));
            }

            if ($request->filled('search')) {
                $search = $request->input('search');
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('subject', 'like', "%{$search}%");
                });
            }

            return $query->latest()->get();
        }, 10);

        return $this->successResponse($messages, 'Contact messages retrieved successfully', 200);
    }

    public function show(int|string $id): JsonResponse
    {
        $message = $this->rememberResource('contact_messages', "admin_show:{$id}", function () use ($id) {
            return ContactMessage::find($id);
        }, 10);

        if (! $message) {
            return $this->errorResponse('Contact message not found.', 404);
        }

        return $this->successResponse($message, 'Contact message retrieved successfully', 200);
    }

    public function update(Request $request, int|string $id): JsonResponse
    {
        $contactMessage = ContactMessage::find($id);

        if (! $contactMessage) {
            return $this->errorResponse('Contact message not found.', 404);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['sometimes', 'required', 'string'],
            'is_read' => ['sometimes', 'boolean'],
        ]);

        $contactMessage->update($validated);
        $this->invalidateResourceCache('contact_messages', 'dashboard');

        return $this->successResponse($contactMessage->fresh(), 'Contact message updated successfully', 200);
    }

    public function destroy(int|string $id): JsonResponse
    {
        $contactMessage = ContactMessage::find($id);

        if (! $contactMessage) {
            return $this->errorResponse('Contact message not found.', 404);
        }

        $contactMessage->delete();
        $this->invalidateResourceCache('contact_messages', 'dashboard');

        return $this->messageResponse('Contact message deleted successfully', 200);
    }
}
