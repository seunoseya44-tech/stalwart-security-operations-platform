<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeploymentUpdate extends Model
{
    protected $guarded = [];

    protected $casts = [
        'reported_at' => 'datetime',
        'meta' => 'array',
    ];

    public function deployment()
    {
        return $this->belongsTo(GuardDeployment::class, 'guard_deployment_id');
    }

    public function securityGuard()
    {
        return $this->belongsTo(Guard::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
