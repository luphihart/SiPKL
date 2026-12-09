<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Notifications\SystemNotification;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $conversations = Conversation::query()
            ->with(['userOne', 'userTwo', 'latestMessage', 'closer'])
            ->where(function ($q) use ($user) {
                $q->where('user_one_id', $user->id)
                    ->orWhere('user_two_id', $user->id);
            })
            ->orderByDesc('last_message_at')
            ->get();

        $activeUsers = User::query()
            ->select(['id', 'name', 'role'])
            ->where('is_active', true)
            ->where('id', '!=', $user->id)
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        $activeConversation = null;
        if ($request->query('conversation')) {
            $activeConversation = Conversation::with(['userOne', 'userTwo', 'closer', 'messages.sender'])
                ->find($request->query('conversation'));

            if ($activeConversation && Gate::allows('view', $activeConversation)) {
                $this->markMessagesRead($activeConversation, $user);
            } else {
                $activeConversation = null;
            }
        } elseif ($conversations->isNotEmpty()) {
            $activeConversation = $conversations->first()->load(['closer', 'messages.sender']);
            $this->markMessagesRead($activeConversation, $user);
        }

        return view('shared.chat.index', [
            'conversations' => $conversations,
            'activeUsers' => $activeUsers,
            'activeConversation' => $activeConversation,
        ]);
    }

    public function start(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'recipient_id' => [
                'required',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('is_active', true)),
            ],
        ], [
            'recipient_id.exists' => 'Pengguna tujuan tidak ditemukan atau tidak aktif.',
        ]);

        $recipient = User::where('is_active', true)->findOrFail($data['recipient_id']);
        if ((int) $recipient->id === (int) $request->user()->id) {
            return back()->with('error', 'Tidak dapat memulai chat dengan diri sendiri.');
        }

        $conversation = Conversation::findOrCreateBetween($request->user(), $recipient);

        return redirect()->route('chat.index', ['conversation' => $conversation->id]);
    }

    public function send(Request $request, Conversation $conversation): RedirectResponse|JsonResponse
    {
        Gate::authorize('send', $conversation);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $sender = $request->user();
        $message = DB::transaction(function () use ($conversation, $sender, $data) {
            $record = Message::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $sender->id,
                'body' => trim($data['body']),
            ]);

            $conversation->update(['last_message_at' => now()]);

            return $record;
        });

        $other = $conversation->otherUser($sender);
        if ($other && $other->is_active) {
            $other->notify(new SystemNotification(
                'Pesan Baru dari '.$sender->name,
                Str::limit($message->body, 90),
                route('chat.index', ['conversation' => $conversation->id]),
                'chat'
            ));
        }

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $message->id,
                'sender_id' => $message->sender_id,
                'sender_name' => $sender->name,
                'body' => $message->body,
                'time' => $message->created_at->format('H:i'),
            ], 201);
        }

        return redirect()->route('chat.index', ['conversation' => $conversation->id]);
    }

    public function close(Request $request, Conversation $conversation): RedirectResponse
    {
        Gate::authorize('close', $conversation);

        $admin = $request->user();
        $conversation->update([
            'closed_at' => now(),
            'closed_by' => $admin->id,
        ]);

        $peer = $conversation->otherUser($admin);
        AuditLogService::log(
            'chat.closed',
            "Admin {$admin->name} menutup percakapan pribadi dengan ".($peer?->name ?? 'Pengguna'),
            $conversation
        );

        return redirect()->route('chat.index', ['conversation' => $conversation->id])
            ->with('success', 'Percakapan telah ditutup.');
    }

    public function reopen(Request $request, Conversation $conversation): RedirectResponse
    {
        Gate::authorize('reopen', $conversation);

        $admin = $request->user();
        $conversation->update([
            'closed_at' => null,
            'closed_by' => null,
        ]);

        $peer = $conversation->otherUser($admin);
        AuditLogService::log(
            'chat.reopened',
            "Admin {$admin->name} membuka kembali percakapan pribadi dengan ".($peer?->name ?? 'Pengguna'),
            $conversation
        );

        return redirect()->route('chat.index', ['conversation' => $conversation->id])
            ->with('success', 'Percakapan dibuka kembali.');
    }

    public function poll(Request $request, Conversation $conversation): JsonResponse
    {
        Gate::authorize('view', $conversation);
        $this->markMessagesRead($conversation, $request->user());

        $afterId = (int) $request->query('after_id', 0);
        $messages = $conversation->messages()
            ->with('sender:id,name')
            ->where('id', '>', $afterId)
            ->get()
            ->map(fn (Message $m) => [
                'id' => $m->id,
                'sender_id' => $m->sender_id,
                'sender_name' => $m->sender->name,
                'body' => $m->body,
                'time' => $m->created_at->format('H:i'),
                'is_mine' => (int) $m->sender_id === (int) $request->user()->id,
            ]);

        return response()->json([
            'messages' => $messages,
            'is_closed' => $conversation->isClosed(),
        ]);
    }

    private function markMessagesRead(Conversation $conversation, User $user): void
    {
        Message::query()
            ->where('conversation_id', $conversation->id)
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }
}
