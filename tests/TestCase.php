<?php

namespace Tests;

use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (in_array(RefreshDatabase::class, class_uses_recursive($this), true)) {
            $this->seedRoles();
        }
    }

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
