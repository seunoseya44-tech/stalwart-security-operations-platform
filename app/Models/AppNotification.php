<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppNotification extends Model
{
    protected $guarded = [];

    protected $casts = [
        'read_at' => 'datetime',
        'metadata' => 'array',
    ];

    public static function notify(User $user, string $title, string $message, ?string $actionUrl = null, string $type = 'info', array $metadata = []): self
    {
        return self::create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl,
            'metadata' => $metadata ?: null,
        ]);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
