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
        'sticker_code',
        'attachment_path',
        'attachment_name',
        'attachment_mime',
        'attachment_size',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'attachment_size' => 'integer',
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

    /**
     * Format a normalized client payload shared across REST responses and Reverb broadcasts.
     *
     * @return array<string, mixed>
     */
    public function toClientPayload(): array
    {
        $attachment = null;
        if ($this->attachment_path) {
            $mime = (string) ($this->attachment_mime ?? '');
            $attachment = [
                'name' => $this->attachment_name ?: basename($this->attachment_path),
                'mime' => $mime,
                'size' => (int) ($this->attachment_size ?? 0),
                'is_image' => str_starts_with($mime, 'image/'),
                'url' => "/chat/messages/{$this->id}/attachment",
            ];
        }

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'recipient_id' => $this->recipient_id,
            'user_name' => $this->user_name,
            'user_avatar' => $this->user_avatar,
            'message' => $this->message,
            'sticker_code' => $this->sticker_code,
            'attachment' => $attachment,
            'read_at' => $this->read_at?->toIso8601String(),
            'created_at' => $this->created_at?->format('H:i') ?? 'now',
        ];
    }
}
