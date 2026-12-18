<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\Auth\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends ApiController
{
    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->load(['role', 'farmerProfile']);

        return $this->success(new UserResource($user));
    }

    public function update(UpdateProfileRequest $request, AuthService $authService): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $updatedUser = $authService->updateProfile(
            user: $user,
            validated: $request->safe()->except(['avatar']),
            avatar: $request->file('avatar'),
        );

        return $this->success(new UserResource($updatedUser), 'Profile updated successfully.');
    }
}
