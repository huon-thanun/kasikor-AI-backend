<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuizOption extends Model
{
    protected $fillable = [
        'question_id',
        'option_text',
        'is_correct',
        'option_order',
    ];

    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
            'option_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<QuizQuestion, $this>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(
            QuizQuestion::class,
            'question_id'
        );
    }

    /**
     * @return HasMany<QuizAttemptAnswer, $this>
     */
    public function attemptAnswers(): HasMany
    {
        return $this->hasMany(
            QuizAttemptAnswer::class,
            'option_id'
        );
    }
}
