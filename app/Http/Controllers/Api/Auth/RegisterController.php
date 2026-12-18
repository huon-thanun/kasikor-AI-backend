<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Services\Auth\AuthService;
use App\Services\Auth\MissingRoleException;
use Illuminate\Http\JsonResponse;

class RegisterController extends ApiController
{
    public function __invoke(RegisterRequest $request, AuthService $authService): JsonResponse
    {
        try {
            $result = $authService->register(
                name: (string) $request->validated('name'),
                phoneNumber: (string) $request->validated('phone_number'),
                password: (string) $request->validated('password'),
            );
        } catch (MissingRoleException) {
            return $this->error('Registration is temporarily unavailable.', [], 500);
        }

        return $this->success([
            'user' => new UserResource($result['user']),
            'token' => $result['token'],
            'token_type' => 'Bearer',
        ], 'Registration successful.', 201);
    }
}
