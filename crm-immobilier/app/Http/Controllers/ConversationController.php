<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Notifications\NewMessageNotification;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ConversationController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:messages.view', only: ['index', 'show']),
            new Middleware('permission:messages.create', only: ['create', 'store']),
            new Middleware('permission:messages.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $search = $request->search;

        $conversations = Conversation::forUser($user->id)
            ->with(['users', 'messages' => fn ($q) => $q->latest()->limit(1)])
            ->withCount(['messages as unread_count' => function ($query) use ($user) {
                $query->where('sender_id', '!=', $user->id)
                    ->whereNull('read_at');
            }])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('subject', 'like', "%{$search}%")
                        ->orWhereHas('users', function ($uq) use ($search) {
                            $uq->where('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('messages', function ($mq) use ($search) {
                            $mq->where('body', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('conversations.index', compact('conversations', 'search'));
    }

    public function create()
    {
        $users = User::where('id', '!=', auth()->id())
            ->orderBy('name')
            ->get();

        return view('conversations.create', compact('users'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'subject' => ['nullable', 'string', 'max:150'],
            'participants' => ['required', 'array', 'min:1'],
            'participants.*' => ['required', 'exists:users,id', Rule::notIn([auth()->id()])],
            'body' => ['required', 'string', 'max:5000'],
        ], [
            'participants.required' => 'Vous devez sélectionner au moins un destinataire.',
            'body.required' => 'Le message est obligatoire.',
        ]);

        $conversation = DB::transaction(function () use ($data) {
            $conversation = Conversation::create([
                'subject' => $data['subject'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $participantIds = array_unique(array_merge($data['participants'], [auth()->id()]));

            $conversation->users()->attach(array_fill_keys($participantIds, [
                'last_read_at' => null,
            ]));

            Message::create([
                'conversation_id' => $conversation->id,
                'sender_id' => auth()->id(),
                'body' => $data['body'],
            ]);

            return $conversation;
        });

        $this->notifyParticipants($conversation, $data['body']);

        return redirect()
            ->route('conversations.show', $conversation)
            ->with('success', 'Conversation créée avec succès.');
    }

    public function show(Conversation $conversation)
    {
        $user = auth()->user();

        if (! $conversation->users->contains($user->id)) {
            abort(403);
        }

        $conversation->markAsRead($user);

        $conversation->load(['users', 'messages.sender']);

        $messages = $conversation->messages()->with('sender')->paginate(50);

        return view('conversations.show', compact('conversation', 'messages'));
    }

    public function reply(Request $request, Conversation $conversation)
    {
        $user = auth()->user();

        if (! $conversation->users->contains($user->id)) {
            abort(403);
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $user->id,
            'body' => $data['body'],
        ]);

        $conversation->touch();
        $conversation->markAsRead($user);

        $this->notifyParticipants($conversation, $data['body'], $message->sender_id);

        return redirect()
            ->route('conversations.show', $conversation)
            ->with('success', 'Message envoyé avec succès.');
    }

    public function destroy(Conversation $conversation)
    {
        $user = auth()->user();

        if (! $conversation->users->contains($user->id)) {
            abort(403);
        }

        $conversation->delete();

        return redirect()
            ->route('conversations.index')
            ->with('success', 'Conversation supprimée avec succès.');
    }

    protected function notifyParticipants(Conversation $conversation, string $body, ?int $exceptSenderId = null): void
    {
        $senderId = $exceptSenderId ?? auth()->id();

        $conversation->users()
            ->where('users.id', '!=', $senderId)
            ->get()
            ->each(function (User $user) use ($conversation, $body, $senderId) {
                $user->notify(new NewMessageNotification($conversation, $body, $senderId));
            });
    }
}
