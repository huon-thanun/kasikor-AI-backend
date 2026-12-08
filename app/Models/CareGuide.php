<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CareGuide extends Model
{
    protected $fillable = [
        'disease_id', 'title', 'description',
        'treatment_type', 'estimated_duration',
    ];

    /**
     * @return BelongsTo<Disease, $this>
     */
    public function disease(): BelongsTo
    {
        return $this->belongsTo(Disease::class);
    }

    /**
     * @return HasMany<CareGuideStep, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(CareGuideStep::class);
    }
}
