<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alert extends Model
{
    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }
}
