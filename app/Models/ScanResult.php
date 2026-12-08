<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScanResult extends Model
{
    protected $fillable = [
        'scan_history_id', 'disease_id', 'rank', 'confidence',
    ];

    protected function casts(): array
    {
        return [
            'confidence' => 'decimal:2',
            'rank' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ScanHistory, $this>
     */
    public function scanHistory(): BelongsTo
    {
        return $this->belongsTo(ScanHistory::class);
    }

    /**
     * @return BelongsTo<Disease, $this>
     */
    public function disease(): BelongsTo
    {
        return $this->belongsTo(Disease::class);
    }
}
