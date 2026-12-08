<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScanFeedback extends Model
{
    protected $fillable = [
        'scan_history_id', 'user_id',
        'is_correct', 'actual_disease_id', 'comment',
    ];

    protected function casts(): array
    {
        return ['is_correct' => 'boolean'];
    }

    /**
     * @return BelongsTo<ScanHistory, $this>
     */
    public function scanHistory(): BelongsTo
    {
        return $this->belongsTo(ScanHistory::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Disease, $this>
     */
    public function actualDisease(): BelongsTo
    {
        return $this->belongsTo(Disease::class, 'actual_disease_id');
    }
}
