<?php

namespace App\Http\Resources;

use App\Models\Disease;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Disease
 */
class DiseaseResource extends JsonResource
{
    /**
     * Transform the disease resource into an array.
     * Care guide & unverified Khmer content are hidden unless is_published is true.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isPublished = (bool) $this->is_published;

        return [
            'id' => $this->id,
            'label_key' => $this->label_key,
            'crop_key' => $this->crop_key,
            'crop_name_en' => $this->crop_name_en,
            'name_en' => $this->name_en,
            'name_km' => $isPublished ? $this->name_km : null,
            'is_healthy' => (bool) $this->is_healthy,
            'is_published' => $isPublished,
            'description_km' => $isPublished ? $this->description_km : null,
            'symptoms_km' => $isPublished ? $this->symptoms_km : null,
            'care_guide_km' => $isPublished ? $this->care_guide_km : null,
        ];
    }
}
