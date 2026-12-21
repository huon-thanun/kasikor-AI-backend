<?php

namespace App\Http\Controllers\Api\Scan;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Scan\ScanFeedbackRequest;
use App\Http\Requests\Scan\StoreScanRequest;
use App\Http\Resources\ScanResource;
use App\Models\ScanHistory;
use App\Models\User;
use App\Services\AI\PredictorUnavailableException;
use App\Services\AI\ScanService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScanController extends ApiController
{
    use AuthorizesRequests;

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $scans = ScanHistory::query()
            ->where('user_id', $user->id)
            ->with(['crop', 'feedback', 'results.disease.careGuides.steps'])
            ->latest('created_at')
            ->latest('id')
            ->paginate(15);

        return $this->paginated($scans, ScanResource::class);
    }

    public function store(StoreScanRequest $request, ScanService $scanService): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $crop = $request->validated('crop');

        try {
            $scan = $scanService->createScan(
                user: $user,
                image: $request->file('image'),
                cropName: is_string($crop) ? $crop : null,
            );
        } catch (PredictorUnavailableException $e) {
            return $this->error($e->getMessage(), [], 503);
        }

        $message = $scan->status === 'low_confidence'
            ? 'រូបភាពមិនច្បាស់ ឬភាពជឿជាក់ទាប។ សូមថតរូបស្លឹកដំណាំឲ្យច្បាស់ឡើងវិញ ឬពិគ្រោះមន្ត្រីកសិកម្ម។'
            : 'Diagnosis completed.';

        return $this->success(new ScanResource($scan), $message, 201);
    }

    public function show(ScanHistory $scan): JsonResponse
    {
        $this->authorize('view', $scan);

        $scan->load(['crop', 'feedback', 'results.disease.careGuides.steps']);

        return $this->success(new ScanResource($scan));
    }

    public function feedback(ScanFeedbackRequest $request, ScanHistory $scan, ScanService $scanService): JsonResponse
    {
        $this->authorize('update', $scan);

        /** @var User $user */
        $user = $request->user();
        $note = $request->validated('note');

        $feedback = $scanService->recordFeedback(
            scan: $scan,
            user: $user,
            isCorrect: (bool) $request->validated('is_correct'),
            note: is_string($note) ? $note : null,
        );

        return $this->success([
            'is_correct' => $feedback->is_correct,
            'note' => $feedback->comment,
        ], 'Feedback saved.');
    }

    public function destroy(ScanHistory $scan, ScanService $scanService): JsonResponse
    {
        $this->authorize('delete', $scan);

        $scanService->deleteScan($scan);

        return $this->success(null, 'Scan deleted.');
    }

    public function destroyAll(Request $request, ScanService $scanService): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $scanService->clearHistory($user);

        return $this->success(null, 'Scan history cleared.');
    }
}
