<?php

namespace Tests;

use App\Models\Role;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Ensure default application roles exist for feature tests.
     */
    protected function seedRoles(): void
    {
        Role::firstOrCreate(
            ['name' => 'admin'],
            ['description' => 'System administrator']
        );

        Role::firstOrCreate(
            ['name' => 'farmer'],
            ['description' => 'Farmer and normal user']
        );
    }
}
