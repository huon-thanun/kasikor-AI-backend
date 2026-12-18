<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $avatarUrl = null;
        if (is_string($this->avatar) && $this->avatar !== '') {
            $avatarUrl = str_starts_with($this->avatar, 'http://') || str_starts_with($this->avatar, 'https://')
                ? $this->avatar
                : Storage::disk('public')->url($this->avatar);
        }

        $profile = $this->farmerProfile;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone_number' => $this->phone_number,
            'email' => $this->email,
            'avatar_url' => $avatarUrl,
            'role' => $this->role?->name,
            'has_password' => is_string($this->password) && $this->password !== '',
            'farmer_profile' => [
                'province' => $profile?->province,
                'district' => $profile?->district,
                'farm_size' => $profile?->farm_size !== null ? (float) $profile->farm_size : null,
                'farm_size_unit' => $profile?->farm_size_unit,
            ],
        ];
    }
}
