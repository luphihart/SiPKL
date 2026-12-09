<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    protected $fillable = [
        'user_one_id',
        'user_two_id',
        'last_message_at',
        'closed_at',
        'closed_by',
    ];

    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function userOne(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_one_id');
    }

    public function userTwo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_two_id');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->orderBy('created_at')->orderBy('id');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public function otherUser(User $current): ?User
    {
        return (int) $this->user_one_id === (int) $current->id
            ? $this->userTwo
            : $this->userOne;
    }

    public function includesUser(User $user): bool
    {
        return (int) $this->user_one_id === (int) $user->id
            || (int) $this->user_two_id === (int) $user->id;
    }

    public function isClosed(): bool
    {
        return $this->closed_at !== null;
    }

    public static function findOrCreateBetween(User $a, User $b): self
    {
        $ids = [(int) $a->id, (int) $b->id];
        sort($ids);

        return self::createOrFirst([
            'user_one_id' => $ids[0],
            'user_two_id' => $ids[1],
        ], [
            'last_message_at' => now(),
        ]);
    }
}
