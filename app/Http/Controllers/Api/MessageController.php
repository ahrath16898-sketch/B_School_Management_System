<?php

namespace App\Http\Controllers\Api;

use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $box = $request->query('box');

        $query = Message::with(['sender', 'receiver'])->latest('id');

        if ($box === 'inbox') {
            $query->where('receiver_id', $userId);
        } elseif ($box === 'sent') {
            $query->where('sender_id', $userId);
        } else {
            $query->where(function ($q) use ($userId) {
                $q->where('sender_id', $userId)->orWhere('receiver_id', $userId);
            });
        }

        if ($request->boolean('unread_only')) {
            $query->whereNull('read_at');
        }

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'receiver_id' => ['required', 'integer', 'exists:users,id', 'different:' . $request->user()->id],
            'body' => ['required', 'string'],
        ]);

        if ((int) $validated['receiver_id'] === (int) $request->user()->id) {
            return $this->error('Cannot send a message to yourself.');
        }

        $message = Message::create([
            'sender_id' => $request->user()->id,
            'receiver_id' => $validated['receiver_id'],
            'body' => $validated['body'],
        ]);

        return $this->created($message->load(['sender', 'receiver']), 'Message sent');
    }

    public function show(Request $request, Message $message): JsonResponse
    {
        $userId = $request->user()->id;
        if ($message->sender_id !== $userId && $message->receiver_id !== $userId) {
            return $this->error('Forbidden.', 403);
        }

        return $this->success($message->load(['sender', 'receiver']));
    }

    public function markAsRead(Request $request, Message $message): JsonResponse
    {
        if ($message->receiver_id !== $request->user()->id) {
            return $this->error('Only the receiver can mark a message as read.', 403);
        }

        if ($message->read_at === null) {
            $message->update(['read_at' => now()]);
        }

        return $this->success($message->load(['sender', 'receiver']), 'Message marked as read');
    }

    public function destroy(Request $request, Message $message): JsonResponse
    {
        $userId = $request->user()->id;
        if ($message->sender_id !== $userId && $message->receiver_id !== $userId) {
            return $this->error('Forbidden.', 403);
        }

        $message->delete();

        return $this->success(null, 'Message deleted');
    }
}
