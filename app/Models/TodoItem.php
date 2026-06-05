<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TodoItem extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = ['title', 'is_completed', 'todo_list_id'];

    protected function casts(): array
    {
        return [
            'is_completed' => 'boolean',
        ];
    }

    public function todoList(): BelongsTo
    {
        return $this->belongsTo(Todo::class, 'todo_list_id');
    }
}
