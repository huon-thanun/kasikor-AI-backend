<?php

namespace App\Http\Resources;

use App\Models\CareGuide;
use App\Models\CareGuideStep;
use App\Models\Disease;
use App\Models\ScanHistory;
use App\Models\ScanResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin ScanHistory
 */
class ScanResource extends JsonResource
{
    public const DISCLAIMER_KM = 'លទ្ធផលនេះគឺជាការវិភាគបឋមដោយ AI សម្រាប់ជាជំនួយប៉ុណ្ណោះ។ សូមពិគ្រោះមន្ត្រីកសិកម្ម មុននឹងប្រើប្រាស់ថ្នាំកសិកម្មណាមួយ។';

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $diseasesByKey = $this->resolveDiseasesByKey();
        $rawTop3 = $this->top3 ?? [];

        $top3 = [];
        foreach ($rawTop3 as $entry) {
            $labelKey = $entry['label_key'];
            $confidence = (float) $entry['confidence'];
            $disease = $diseasesByKey->get($labelKey);

            $top3[] = [
                'label_key' => $labelKey,
                'confidence' => $confidence,
                'disease' => $disease !== null ? $this->formatDisease($disease) : null,
            ];
        }

        return [
            'id' => $this->id,
            'image_url' => Storage::disk('public')->url($this->image_path),
            'crop' => $this->crop?->name,
            'status' => $this->status,
            'best_label' => $this->best_label,
            'confidence' => $this->confidence !== null ? (float) $this->confidence : null,
            'model_version' => $this->model_version,
            'top3' => $top3,
            'disclaimer' => self::DISCLAIMER_KM,
            'feedback' => $this->feedback !== null ? [
                'is_correct' => $this->feedback->is_correct,
                'note' => $this->feedback->comment,
            ] : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return Collection<string, Disease>
     */
    protected function resolveDiseasesByKey(): Collection
    {
        /** @var Collection<string, Disease> $fromResults */
        $fromResults = $this->results
            ->map(static fn (ScanResult $result): ?Disease => $result->disease)
            ->filter(static fn (?Disease $disease): bool => $disease !== null && is_string($disease->label_key))
            ->keyBy(static fn (Disease $disease): string => (string) $disease->label_key);

        if ($fromResults->isNotEmpty()) {
            return $fromResults;
        }

        $labelKeys = array_map(
            static fn (array $entry): string => $entry['label_key'],
            $this->top3 ?? []
        );

        if ($labelKeys === []) {
            return collect();
        }

        /** @var Collection<string, Disease> $loaded */
        $loaded = Disease::query()
            ->with(['careGuides.steps' => fn ($q) => $q->orderBy('step_number')])
            ->whereIn('label_key', $labelKeys)
            ->get()
            ->keyBy(static fn (Disease $disease): string => (string) $disease->label_key);

        return $loaded;
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatDisease(Disease $disease): array
    {
        /** @var CareGuide|null $guide */
        $guide = $disease->careGuides->first();

        $steps = $guide !== null
            ? $guide->steps
                ->sortBy('step_number')
                ->values()
                ->map(static fn (CareGuideStep $step): array => [
                    'step_number' => $step->step_number,
                    'title' => $step->title,
                    'instruction' => $step->instruction,
                ])
                ->all()
            : [];

        return [
            'name_km' => $disease->name_km ?? $disease->name,
            'latin_name' => $disease->scientific_name,
            'symptoms' => $disease->symptoms_km ?? $disease->symptoms,
            'prevention' => $disease->prevention_km ?? $disease->prevention,
            'treatment' => $disease->treatment_km ?? 'ពិគ្រោះមន្ត្រីកសិកម្ម',
            'care_guide' => $steps,
        ];
    }
}
