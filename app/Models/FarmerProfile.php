<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FarmerProfile extends Model
{
    protected $fillable = [
        'user_id', 'gender', 'date_of_birth',
        'province', 'district', 'commune', 'village',
        'farm_size', 'farm_size_unit', 'farming_experience_years',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'farm_size' => 'decimal:2',
            'farming_experience_years' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
