<?php

namespace App\Http\Controllers\Api\Scan;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Scan\ScanFeedbackRequest;
use App\Http\Requests\Scan\StoreScanRequest;
use App\Http\Resources\ScanResource;
use App\Models\Scan;
use App\Models\User;
use App\Services\Ai\PredictorUnavailableException;
use App\Services\Ai\ScanDecision;
use App\Services\Ai\ScanService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ScanController extends ApiController
{
    use AuthorizesRequests;

    public const SERVICE_UNAVAILABLE_KM = 'ប្រព័ន្ធវិភាគមិនទាន់ដំណើរការ សូមព្យាយាមម្តងទៀត';

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $scans = Scan::query()
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->latest('id')
            ->paginate(15);

        return $this->paginated($scans, ScanResource::class);
    }

    public function store(StoreScanRequest $request, ScanService $scanService): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $scan = $scanService->createScan(
                user: $user,
                image: $request->file('image'),
            );
        } catch (PredictorUnavailableException) {
            return $this->error(self::SERVICE_UNAVAILABLE_KM, [], 503);
        }

        $message = $scan->status === ScanDecision::STATUS_LOW_CONFIDENCE
            ? ScanDecision::LOW_CONFIDENCE_MESSAGE_KM
            : 'Scan completed.';

        return $this->success(new ScanResource($scan), $message, 201);
    }

    public function show(Scan $scan): JsonResponse
    {
        $this->authorize('view', $scan);

        return $this->success(new ScanResource($scan));
    }

    public function image(Scan $scan): StreamedResponse|JsonResponse
    {
        $this->authorize('view', $scan);

        if (! Storage::disk('local')->exists($scan->image_path)) {
            return $this->error('Not found.', [], 404);
        }

        return Storage::disk('local')->response($scan->image_path);
    }

    public function feedback(ScanFeedbackRequest $request, Scan $scan, ScanService $scanService): JsonResponse
    {
        $this->authorize('update', $scan);

        $correctLabelKey = $request->validated('correct_label_key');
        $note = $request->validated('note');

        $updated = $scanService->recordFeedback(
            scan: $scan,
            correct: (bool) $request->validated('correct'),
            correctLabelKey: is_string($correctLabelKey) ? $correctLabelKey : null,
            note: is_string($note) ? $note : null,
        );

        return $this->success([
            'correct' => $updated->feedback_correct,
            'correct_label_key' => $updated->feedback_label_key,
            'note' => $updated->feedback_note,
        ], 'Feedback saved.');
    }

    public function destroy(Scan $scan, ScanService $scanService): JsonResponse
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
