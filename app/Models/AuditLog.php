<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditLog extends Model
{
    protected $guarded = [];

    protected $casts = [
        'metadata' => 'array',
    ];

    public static function record(string $action, string $description, ?Model $auditable = null, array $metadata = [], ?string $module = null, ?Request $request = null): self
    {
        $user = Auth::user();
        $request ??= request();

        return self::create([
            'user_id' => $user?->id,
            'actor_name' => $user?->name,
            'actor_role' => $user?->role,
            'action' => $action,
            'module' => $module,
            'auditable_type' => $auditable ? $auditable::class : null,
            'auditable_id' => $auditable?->getKey(),
            'description' => $description,
            'metadata' => $metadata ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? str($request->userAgent())->limit(500, '')->toString() : null,
        ]);
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }
}
