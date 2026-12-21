<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailySensorSummary extends Model
{
    protected $fillable = [
        'station_id',
        'bucket_start',
        'water_min_cm',
        'water_max_cm',
        'water_avg_cm',
        'flow_min_lpm',
        'flow_max_lpm',
        'flow_avg_lpm',
        'readings_count',
        'anomaly_count',
        'blockage_count',
    ];

    protected function casts(): array
    {
        return [
            'bucket_start' => 'datetime',
            'water_min_cm' => 'decimal:2',
            'water_max_cm' => 'decimal:2',
            'water_avg_cm' => 'decimal:2',
            'flow_min_lpm' => 'decimal:2',
            'flow_max_lpm' => 'decimal:2',
            'flow_avg_lpm' => 'decimal:2',
            'readings_count' => 'integer',
            'anomaly_count' => 'integer',
            'blockage_count' => 'integer',
        ];
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }
}
