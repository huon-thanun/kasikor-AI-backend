<?php

namespace App\Services\Ai;

use App\Models\Scan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ScanService
{
    public function __construct(
        protected DiseasePredictor $predictor,
        protected ScanDecision $decision,
    ) {}

    /**
     * Store uploaded image on the private disk, run AI inference, apply ScanDecision, and persist Scan.
     *
     * @throws PredictorUnavailableException
     */
    public function createScan(User $user, UploadedFile $image): Scan
    {
        $extension = strtolower($image->extension() ?: $image->guessExtension() ?: 'jpg');
        $filename = Str::uuid()->toString().'.'.$extension;
        $directory = "scans/{$user->id}";

        $storedPath = $image->storeAs($directory, $filename, 'local');

        if (! is_string($storedPath) || $storedPath === '') {
            throw new PredictorUnavailableException('Unable to store uploaded scan image.');
        }

        $absolutePath = Storage::disk('local')->path($storedPath);

        try {
            $result = $this->predictor->predict($absolutePath);
        } catch (PredictorUnavailableException $e) {
            Storage::disk('local')->delete($storedPath);

            throw $e;
        }

        $status = $this->decision->decide($result->predictions);
        $top = $result->top();

        return Scan::create([
            'user_id' => $user->id,
            'image_path' => $storedPath,
            'status' => $status,
            'top_label_key' => $top?->labelKey,
            'top_confidence' => $top?->confidence,
            'predictions' => $result->predictionsToArray(),
            'model_version' => $result->modelVersion,
            'latency_ms' => $result->latencyMs,
        ]);
    }

    public function recordFeedback(Scan $scan, bool $correct, ?string $correctLabelKey, ?string $note): Scan
    {
        $scan->update([
            'feedback_correct' => $correct,
            'feedback_label_key' => $correctLabelKey,
            'feedback_note' => $note,
        ]);

        return $scan;
    }

    public function deleteScan(Scan $scan): void
    {
        if ($scan->image_path !== '') {
            Storage::disk('local')->delete($scan->image_path);
        }

        $scan->delete();
    }

    public function clearHistory(User $user): void
    {
        $paths = $user->scans()
            ->pluck('image_path')
            ->filter(static fn (mixed $path): bool => is_string($path) && $path !== '')
            ->all();

        if ($paths !== []) {
            Storage::disk('local')->delete($paths);
        }

        $user->scans()->delete();
    }
}
