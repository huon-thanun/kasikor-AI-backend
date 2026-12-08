<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CareGuideStep extends Model
{
    protected $fillable = [
        'care_guide_id', 'step_number',
        'title', 'instruction', 'image_path',
    ];

    protected function casts(): array
    {
        return [
            'step_number' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<CareGuide, $this>
     */
    public function careGuide(): BelongsTo
    {
        return $this->belongsTo(CareGuide::class);
    }
}
