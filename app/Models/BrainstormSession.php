<?php

namespace App\Models;

use Database\Factories\BrainstormSessionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class BrainstormSession extends Model
{
    /** @use HasFactory<BrainstormSessionFactory> */
    use HasFactory;

    protected $fillable = ['title', 'prompt', 'response', 'messages', 'note_id', 'user_id', 'uuid'];

    protected function casts(): array
    {
        return [
            'messages' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $session) {
            if (!$session->uuid) {
                $session->uuid = (string) Str::uuid();
            }
            if (!$session->messages) {
                $session->messages = [];
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function note(): BelongsTo
    {
        return $this->belongsTo(Note::class);
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
