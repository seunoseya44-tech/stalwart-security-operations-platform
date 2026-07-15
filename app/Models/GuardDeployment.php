<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class GuardDeployment extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'assigned_guard_ids' => 'array',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function updates()
    {
        return $this->hasMany(DeploymentUpdate::class);
    }
}
