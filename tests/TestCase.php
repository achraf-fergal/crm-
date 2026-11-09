<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Traits\WithSuperAdmin;

abstract class TestCase extends BaseTestCase
{
    use WithSuperAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpPermissions();
    }
}
