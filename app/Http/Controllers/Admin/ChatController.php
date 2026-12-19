<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\StoreAdminChatMessageRequest;
use App\Models\AdminConversation;
use App\Models\User;
use App\Notifications\AdminMessageReceivedNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function index(Request $request): View
    {
        $selectedCategory = $this->selectedCategory($request);

        $conversations = AdminConversation::query()
            ->whereHas('user', fn (Builder $query): Builder => $query->whereIn('role', UserRole::selfRegistrationValues()))
            ->with(['user', 'latestMessage'])
            ->withCount(['messages as unread_count' => function (Builder $query): void {
                $query
                    ->whereColumn('admin_messages.sender_id', 'admin_conversations.user_id')
                    ->where(function (Builder $query): void {
                        $query
                            ->whereNull('admin_conversations.admin_last_read_at')
                            ->orWhereColumn('admin_messages.created_at', '>', 'admin_conversations.admin_last_read_at');
                    });
            }])
            ->when($selectedCategory !== null, fn (Builder $query): Builder => $query
                ->whereHas('user', fn (Builder $query): Builder => $query->where('role', $selectedCategory->value)))
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $roleCounts = AdminConversation::query()
            ->join('users', 'users.id', '=', 'admin_conversations.user_id')
            ->whereIn('users.role', UserRole::selfRegistrationValues())
            ->selectRaw('users.role as role, count(*) as aggregate')
            ->groupBy('users.role')
            ->pluck('aggregate', 'role');

        $categories = collect(UserRole::selfRegistrationOptions())
            ->mapWithKeys(fn (UserRole $role): array => [$role->value => $role->registrationLabel()])
            ->all();

        $counts = ['all' => (int) $roleCounts->sum()];

        foreach (array_keys($categories) as $value) {
            $counts[$value] = (int) $roleCounts->get($value, 0);
        }

        return view('admin.chats.index', [
            'conversations' => $conversations,
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
            'counts' => $counts,
        ]);
    }

    public function create(Request $request): View
    {
        $search = $request->query('search');
        $search = is_string($search) ? trim($search) : null;
        $search = $search === '' ? null : $search;

        $users = User::query()
            ->whereIn('role', UserRole::selfRegistrationValues())
            ->when($search !== null, function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $conversations = AdminConversation::query()
            ->whereIn('user_id', $users->pluck('id'))
            ->get()
            ->keyBy('user_id');

        return view('admin.chats.create', [
            'users' => $users,
            'conversations' => $conversations,
            'search' => $search ?? '',
        ]);
    }

    public function show(Request $request, AdminConversation $conversation): View
    {
        $conversation->load(['user', 'messages.sender']);
        $conversation->update(['admin_last_read_at' => now()]);

        return view('admin.chats.show', [
            'conversation' => $conversation,
            'messages' => $conversation->messages,
            'selectedCategory' => $this->selectedCategory($request),
        ]);
    }

    public function storeMessage(StoreAdminChatMessageRequest $request, AdminConversation $conversation): RedirectResponse
    {
        $message = $conversation->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        $conversation->update([
            'last_message_at' => $message->created_at ?? now(),
            'admin_last_read_at' => now(),
        ]);

        $conversation->loadMissing('user');

        if ($user = $conversation->user) {
            $user->notify(new AdminMessageReceivedNotification($conversation, $message));
        }

        $selectedCategory = $this->selectedCategory($request);

        return to_route('admin.chats.show', array_filter([
            'conversation' => $conversation,
            'category' => $selectedCategory?->value,
        ]))->with('status', __('Message sent.'));
    }

    public function start(User $user): RedirectResponse
    {
        abort_if($user->isAdmin(), 404);

        $conversation = AdminConversation::query()->firstOrCreate([
            'user_id' => $user->id,
        ]);

        return to_route('admin.chats.show', $conversation);
    }

    private function selectedCategory(Request $request): ?UserRole
    {
        $value = $request->query('category');

        if (! is_string($value)) {
            return null;
        }

        $role = UserRole::tryFrom($value);

        return $role !== null && in_array($role, UserRole::selfRegistrationOptions(), true)
            ? $role
            : null;
    }
}
