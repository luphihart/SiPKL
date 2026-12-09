<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        return $conversation->includesUser($user);
    }

    public function send(User $user, Conversation $conversation): bool
    {
        return $user->is_active
            && $conversation->includesUser($user)
            && ! $conversation->isClosed();
    }

    public function close(User $user, Conversation $conversation): bool
    {
        return $user->isAdmin()
            && $conversation->includesUser($user)
            && ! $conversation->isClosed();
    }

    public function reopen(User $user, Conversation $conversation): bool
    {
        return $user->isAdmin()
            && $conversation->includesUser($user)
            && $conversation->isClosed();
    }
}
