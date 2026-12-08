<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Disease extends Model
{
    protected $fillable = [
        'category_id', 'name', 'scientific_name',
        'description', 'symptoms', 'causes',
        'prevention', 'severity', 'image_path', 'status',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(DiseaseCategory::class, 'category_id');
    }

    public function crops(): BelongsToMany
    {
        return $this->belongsToMany(
            Crop::class,
            'crop_diseases',
            'disease_id',
            'crop_id'
        )->withTimestamps();
    }

    public function careGuides(): HasMany
    {
        return $this->hasMany(CareGuide::class);
    }

    public function scanResults(): HasMany
    {
        return $this->hasMany(ScanResult::class);
    }
}