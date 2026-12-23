<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property list<array{label_key: string, confidence: float}> $predictions
 */
class Scan extends Model
{
    protected $fillable = [
        'user_id',
        'image_path',
        'status',
        'top_label_key',
        'top_confidence',
        'predictions',
        'model_version',
        'latency_ms',
        'feedback_correct',
        'feedback_label_key',
        'feedback_note',
    ];

    protected function casts(): array
    {
        return [
            'top_confidence' => 'float',
            'predictions' => 'array',
            'latency_ms' => 'integer',
            'feedback_correct' => 'boolean',
        ];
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
    public function topDisease(): BelongsTo
    {
        return $this->belongsTo(Disease::class, 'top_label_key', 'label_key');
    }
}
