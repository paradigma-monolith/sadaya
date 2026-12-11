<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'recipient_id',
        'user_name',
        'user_avatar',
        'message',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function scopePublicRoom(Builder $query): Builder
    {
        return $query->whereNull('recipient_id');
    }

    public function scopeDirectBetween(Builder $query, int $userA, int $userB): Builder
    {
        return $query->where(function (Builder $outer) use ($userA, $userB) {
            $outer->where(function (Builder $q) use ($userA, $userB) {
                $q->where('user_id', $userA)->where('recipient_id', $userB);
            })->orWhere(function (Builder $q) use ($userA, $userB) {
                $q->where('user_id', $userB)->where('recipient_id', $userA);
            });
        });
    }
}
