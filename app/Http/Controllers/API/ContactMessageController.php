<?php

namespace App\Http\Controllers\API;

use App\Http\Requests\API\StoreContactMessageRequest;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;

class ContactMessageController extends BaseApiController
{
    /**
     * Submit a new contact message from the storefront Contact Us form.
     */
    public function store(StoreContactMessageRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $contactMessage = ContactMessage::create($validated);
        $this->invalidateResourceCache('contact_messages', 'dashboard');

        return $this->successResponse($contactMessage->fresh(), 'Contact message sent successfully', 201);
    }
}
