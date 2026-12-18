<?php

namespace App\Services\Auth;

readonly class FirebaseUserData
{
    public function __construct(
        public string $uid,
        public ?string $phoneNumber = null,
        public ?string $email = null,
        public ?string $name = null,
        public ?string $picture = null,
        public ?string $signInProvider = null,
        public ?int $authTime = null,
    ) {}
}
