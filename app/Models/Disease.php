<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

class Disease extends Model
{
    protected $fillable = [
        'category_id',
        'label_key',
        'crop_key',
        'crop_name_en',
        'name',
        'name_en',
        'name_km',
        'is_healthy',
        'scientific_name',
        'description',
        'description_km',
        'symptoms',
        'symptoms_km',
        'causes',
        'prevention',
        'care_guide_km',
        'severity',
        'image_path',
        'status',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'is_healthy' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<DiseaseCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(DiseaseCategory::class, 'category_id');
    }

    /**
     * @return BelongsToMany<Crop, $this, Pivot, 'pivot'>
     */
    public function crops(): BelongsToMany
    {
        return $this->belongsToMany(
            Crop::class,
            'crop_diseases',
            'disease_id',
            'crop_id'
        )->withTimestamps();
    }

    /**
     * @return HasMany<CareGuide, $this>
     */
    public function careGuides(): HasMany
    {
        return $this->hasMany(CareGuide::class);
    }

    /**
     * @return HasMany<ScanResult, $this>
     */
    public function scanResults(): HasMany
    {
        return $this->hasMany(ScanResult::class);
    }
}
