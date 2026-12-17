<?php

use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

uses(TestCase::class);

test('api response success formats payload correctly', function () {
    $responder = new class
    {
        use ApiResponse;

        public function make(): JsonResponse
        {
            return $this->success(['id' => 1], 'Created', 201);
        }
    };

    $response = $responder->make();

    expect($response->getStatusCode())->toBe(201)
        ->and($response->getData(true))->toBe([
            'success' => true,
            'message' => 'Created',
            'data' => ['id' => 1],
        ]);
});

test('api response error omits errors key when empty and includes it when present', function () {
    $responder = new class
    {
        use ApiResponse;

        public function makeEmpty(): JsonResponse
        {
            return $this->error('Bad request', [], 400);
        }

        public function makeWithErrors(): JsonResponse
        {
            return $this->error('Validation failed.', ['phone' => ['Required']], 422);
        }
    };

    $emptyResponse = $responder->makeEmpty();
    $withErrorsResponse = $responder->makeWithErrors();

    expect($emptyResponse->getStatusCode())->toBe(400)
        ->and($emptyResponse->getData(true))->toBe([
            'success' => false,
            'message' => 'Bad request',
        ])
        ->and($withErrorsResponse->getStatusCode())->toBe(422)
        ->and($withErrorsResponse->getData(true))->toBe([
            'success' => false,
            'message' => 'Validation failed.',
            'errors' => ['phone' => ['Required']],
        ]);
});

test('api response paginated formats items and meta correctly', function () {
    $paginator = new LengthAwarePaginator(
        items: [['id' => 1, 'name' => 'Rice'], ['id' => 2, 'name' => 'Mango']],
        total: 5,
        perPage: 2,
        currentPage: 1
    );

    $responder = new class
    {
        use ApiResponse;

        /**
         * @param  LengthAwarePaginator<int, array{id: int, name: string}>  $paginator
         */
        public function make(LengthAwarePaginator $paginator): JsonResponse
        {
            return $this->paginated($paginator, JsonResource::class, 'Listed');
        }
    };

    $response = $responder->make($paginator);

    expect($response->getStatusCode())->toBe(200)
        ->and($response->getData(true))->toBe([
            'success' => true,
            'message' => 'Listed',
            'data' => [
                'items' => [
                    ['id' => 1, 'name' => 'Rice'],
                    ['id' => 2, 'name' => 'Mango'],
                ],
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 3,
                    'per_page' => 2,
                    'total' => 5,
                ],
            ],
        ]);
});
