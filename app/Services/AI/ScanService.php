<?php

namespace App\Services\AI;

use App\Contracts\DiseasePredictor;
use App\Models\Crop;
use App\Models\Disease;
use App\Models\ScanFeedback;
use App\Models\ScanHistory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ScanService
{
    public function __construct(
        protected DiseasePredictor $predictor,
    ) {}

    /**
     * Store the uploaded leaf image, run AI inference, and persist scan history and results.
     *
     * @throws PredictorUnavailableException
     */
    public function createScan(User $user, UploadedFile $image, ?string $cropName = null): ScanHistory
    {
        $storedPath = $image->store('scans', 'public');

        if (! is_string($storedPath) || $storedPath === '') {
            throw new PredictorUnavailableException('Unable to store uploaded scan image.');
        }

        $absolutePath = Storage::disk('public')->path($storedPath);

        try {
            $prediction = $this->predictor->predict($absolutePath);
        } catch (PredictorUnavailableException $e) {
            Storage::disk('public')->delete($storedPath);

            throw $e;
        }

        $threshold = (float) config('ai.confidence_threshold', 0.60);
        $topConfidence = $prediction->topConfidence();
        $status = $topConfidence < $threshold ? 'low_confidence' : 'completed';

        $cropId = null;
        if (is_string($cropName) && trim($cropName) !== '') {
            $cropId = Crop::query()
                ->whereRaw('LOWER(name) = ?', [strtolower(trim($cropName))])
                ->value('id');
        }

        return DB::transaction(function () use ($user, $cropId, $storedPath, $prediction, $topConfidence, $status): ScanHistory {
            $scan = ScanHistory::create([
                'user_id' => $user->id,
                'crop_id' => $cropId,
                'image_path' => $storedPath,
                'top3' => $prediction->top3ToArray(),
                'best_label' => $prediction->topLabel(),
                'confidence' => $topConfidence,
                'model_provider' => (string) config('ai.predictor', 'fake'),
                'model_version' => $prediction->modelVersion,
                'status' => $status,
                'scanned_at' => now(),
            ]);

            $labelKeys = array_map(
                static fn (PredictionItem $item): string => $item->labelKey,
                $prediction->top3
            );

            $diseasesByKey = Disease::query()
                ->whereIn('label_key', $labelKeys)
                ->pluck('id', 'label_key');

            foreach ($prediction->top3 as $index => $item) {
                $scan->results()->create([
                    'disease_id' => $diseasesByKey->get($item->labelKey),
                    'rank' => $index + 1,
                    'confidence' => round($item->confidence * 100, 2),
                ]);
            }

            return $scan->load(['crop', 'feedback', 'results.disease.careGuides.steps']);
        });
    }

    public function recordFeedback(ScanHistory $scan, User $user, bool $isCorrect, ?string $note): ScanFeedback
    {
        return ScanFeedback::updateOrCreate(
            ['scan_history_id' => $scan->id],
            [
                'user_id' => $user->id,
                'is_correct' => $isCorrect,
                'comment' => $note,
            ]
        );
    }

    public function deleteScan(ScanHistory $scan): void
    {
        if ($scan->image_path !== '') {
            Storage::disk('public')->delete($scan->image_path);
        }

        $scan->delete();
    }

    public function clearHistory(User $user): void
    {
        $paths = $user->scanHistories()
            ->whereNotNull('image_path')
            ->pluck('image_path')
            ->filter(fn (mixed $path): bool => is_string($path) && $path !== '')
            ->all();

        if ($paths !== []) {
            Storage::disk('public')->delete($paths);
        }

        $user->scanHistories()->delete();
    }
}
