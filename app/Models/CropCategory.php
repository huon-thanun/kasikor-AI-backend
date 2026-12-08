<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CropCategory extends Model
{
    protected $fillable = ['name', 'description', 'image_path'];

    /**
     * @return HasMany<Crop, $this>
     */
    public function crops(): HasMany
    {
        return $this->hasMany(Crop::class, 'category_id');
    }
}
