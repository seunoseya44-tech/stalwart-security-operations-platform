<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class QuoteRequest extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'preferred_start_date' => 'date',
    ];

    public function convertedClient()
    {
        return $this->belongsTo(Client::class, 'converted_client_id');
    }
}
