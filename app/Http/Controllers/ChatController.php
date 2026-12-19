<?php

namespace App\Http\Controllers;

use App\Http\Requests\Chat\StoreUserChatMessageRequest;
use App\Models\AdminConversation;
use App\Models\User;
use App\Notifications\AdminMessageReceivedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return $user->canAccessAdminSegment('chat')
                ? to_route('admin.chats.index')
                : to_route('admin.dashboard');
        }

        $conversation = AdminConversation::query()
            ->where('user_id', $user->id)
            ->first();

        if ($conversation !== null) {
            $conversation->update(['user_last_read_at' => now()]);
            $messages = $conversation->messages()->with('sender')->get();
        } else {
            $messages = collect();
        }

        return view('chats.show', [
            'conversation' => $conversation,
            'messages' => $messages,
        ]);
    }

    public function store(StoreUserChatMessageRequest $request): RedirectResponse
    {
        $user = $request->user();

        $conversation = AdminConversation::query()->firstOrCreate([
            'user_id' => $user->id,
        ]);

        $message = $conversation->messages()->create([
            'sender_id' => $user->id,
            'body' => $request->validated('body'),
        ]);

        $conversation->update([
            'last_message_at' => $message->created_at ?? now(),
            'user_last_read_at' => now(),
        ]);

        $admins = User::query()->adminsWithSegment('chat')->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new AdminMessageReceivedNotification($conversation, $message));
        }

        return to_route('messages.index')->with('status', __('Message sent to the admin team.'));
    }
}
