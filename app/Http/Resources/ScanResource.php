<?php

namespace App\Http\Resources;

use App\Models\Disease;
use App\Models\Scan;
use App\Services\Ai\ScanDecision;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * @mixin Scan
 */
class ScanResource extends JsonResource
{
    /**
     * Transform the scan resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $rawPredictions = $this->predictions;
        $labelKeys = array_map(
            static fn (array $entry): string => $entry['label_key'],
            $rawPredictions
        );

        /** @var Collection<string, Disease> $diseasesByKey */
        $diseasesByKey = $labelKeys !== []
            ? Disease::query()
                ->whereIn('label_key', $labelKeys)
                ->get()
                ->keyBy(static fn (Disease $disease): string => (string) $disease->label_key)
            : collect();

        $formattedPredictions = [];
        foreach ($rawPredictions as $entry) {
            $labelKey = $entry['label_key'];
            $disease = $diseasesByKey->get($labelKey);

            $formattedPredictions[] = [
                'label_key' => $labelKey,
                'confidence' => (float) $entry['confidence'],
                'disease' => $disease !== null ? (new DiseaseResource($disease))->resolve($request) : null,
            ];
        }

        $isLowConfidence = $this->status === ScanDecision::STATUS_LOW_CONFIDENCE;
        $diagnosis = (! $isLowConfidence && isset($formattedPredictions[0]))
            ? $formattedPredictions[0]
            : null;

        return [
            'id' => $this->id,
            'status' => $this->status,
            'message_km' => $isLowConfidence ? ScanDecision::LOW_CONFIDENCE_MESSAGE_KM : null,
            'image_url' => route('api.scans.image', ['scan' => $this->id]),
            'diagnosis' => $diagnosis,
            'predictions' => $formattedPredictions,
            'model_version' => $this->model_version,
            'latency_ms' => $this->latency_ms,
            'feedback' => $this->feedback_correct !== null ? [
                'correct' => $this->feedback_correct,
                'correct_label_key' => $this->feedback_label_key,
                'note' => $this->feedback_note,
            ] : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
