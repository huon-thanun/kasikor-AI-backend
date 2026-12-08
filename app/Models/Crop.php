<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

class Crop extends Model
{
    protected $fillable = [
        'category_id', 'name', 'scientific_name',
        'description', 'image_path', 'status',
    ];

    /**
     * @return BelongsTo<CropCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(CropCategory::class, 'category_id');
    }

    /**
     * @return BelongsToMany<Disease, $this, Pivot, 'pivot'>
     */
    public function diseases(): BelongsToMany
    {
        return $this->belongsToMany(
            Disease::class,
            'crop_diseases',
            'crop_id',
            'disease_id'
        )->withTimestamps();
    }

    /**
     * @return HasMany<ScanHistory, $this>
     */
    public function scanHistories(): HasMany
    {
        return $this->hasMany(ScanHistory::class);
    }
}
