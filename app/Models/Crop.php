<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Crop extends Model
{
    protected $fillable = [
        'category_id', 'name', 'scientific_name',
        'description', 'image_path', 'status',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(CropCategory::class, 'category_id');
    }

    public function diseases(): BelongsToMany
    {
        return $this->belongsToMany(
            Disease::class,
            'crop_diseases',
            'crop_id',
            'disease_id'
        )->withTimestamps();
    }

    public function scanHistories(): HasMany
    {
        return $this->hasMany(ScanHistory::class);
    }
}