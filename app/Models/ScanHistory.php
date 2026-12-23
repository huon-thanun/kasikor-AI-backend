<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ScanHistory extends Model
{
    protected $fillable = [
        'user_id', 'crop_id', 'image_path',
        'model_provider', 'model_name',
        'status', 'error_message', 'scanned_at',
    ];

    protected function casts(): array
    {
        return ['scanned_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Crop, $this>
     */
    public function crop(): BelongsTo
    {
        return $this->belongsTo(Crop::class, 'crop_id');
    }

    /**
     * @return HasMany<ScanResult, $this>
     */
    public function results(): HasMany
    {
        return $this->hasMany(ScanResult::class)->orderBy('rank');
    }

    /**
     * @return HasOne<ScanFeedback, $this>
     */
    public function feedback(): HasOne
    {
        return $this->hasOne(ScanFeedback::class);
    }
}
