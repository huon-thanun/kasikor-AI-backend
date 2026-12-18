<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Auth\FirebaseAuthRequest;
use App\Http\Resources\UserResource;
use App\Services\Auth\AuthService;
use App\Services\Auth\InvalidFirebaseTokenException;
use App\Services\Auth\MissingRoleException;
use Illuminate\Http\JsonResponse;

class FirebaseAuthController extends ApiController
{
    public function __invoke(FirebaseAuthRequest $request, AuthService $authService): JsonResponse
    {
        $fallbackName = $request->validated('name');

        try {
            $result = $authService->authenticateWithFirebase(
                idToken: (string) $request->validated('id_token'),
                provider: (string) $request->validated('provider'),
                fallbackName: is_string($fallbackName) ? $fallbackName : null,
            );
        } catch (InvalidFirebaseTokenException) {
            return $this->error('Invalid or expired Firebase token.', [], 401);
        } catch (MissingRoleException) {
            return $this->error('Authentication is temporarily unavailable.', [], 500);
        }

        return $this->success([
            'user' => new UserResource($result['user']),
            'token' => $result['token'],
            'token_type' => 'Bearer',
        ], 'Authenticated successfully.');
    }
}
