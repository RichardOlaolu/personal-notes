<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Note extends Model {
    protected $fillable = ['user_id', 'title', 'content', 'is_archived'];

    protected $casts = [
        'is_archived' => 'boolean',
    ];

    // Laravel relationship (if you have User model)
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Your custom methods using Eloquent
    public function findByUser(int $userId, bool $includeArchived = false)
    {
        $query = $this->where('user_id', $userId);

        if (!$includeArchived) {
            $query->where('is_archived', false);
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    public function findByIdAndUser(int $noteId, int $userId)
    {
        return $this->where('id', $noteId)
            ->where('user_id', $userId)
            ->first();
    }

}
