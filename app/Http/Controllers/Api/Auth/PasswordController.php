<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use App\Services\Auth\AuthService;
use App\Services\Auth\InvalidFirebaseTokenException;
use Illuminate\Http\JsonResponse;

class PasswordController extends ApiController
{
    public function reset(ResetPasswordRequest $request, AuthService $authService): JsonResponse
    {
        try {
            $status = $authService->resetPasswordWithFirebase(
                idToken: (string) $request->validated('id_token'),
                newPassword: (string) $request->validated('password'),
            );
        } catch (InvalidFirebaseTokenException) {
            return $this->error('Invalid or expired Firebase token.', [], 401);
        }

        if ($status === 'expired_otp') {
            return $this->error('OTP verification has expired. Please verify the OTP again.', [], 401);
        }

        if ($status === 'not_found') {
            return $this->error('No account for this phone number.', [], 404);
        }

        return $this->success(null, 'Password reset successful.');
    }

    public function change(ChangePasswordRequest $request, AuthService $authService): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $authService->changePassword(
            user: $user,
            newPassword: (string) $request->validated('password'),
        );

        return $this->success(null, 'Password updated successfully.');
    }
}
