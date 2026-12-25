<?php

namespace App\Http\Controllers\Api\Scan;

use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\DiseaseResource;
use App\Models\Disease;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DiseaseController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $cropKey = $request->query('crop_key');

        $diseases = Disease::query()
            ->where('is_published', true)
            ->when(
                is_string($cropKey) && trim($cropKey) !== '',
                static fn ($q) => $q->where('crop_key', trim($cropKey))
            )
            ->orderBy('crop_name_en')
            ->orderBy('name_en')
            ->paginate(20);

        return $this->paginated($diseases, DiseaseResource::class);
    }

    public function show(string $labelKey): JsonResponse
    {
        $disease = Disease::query()
            ->where('label_key', $labelKey)
            ->where('is_published', true)
            ->firstOrFail();

        return $this->success(new DiseaseResource($disease));
    }
}
