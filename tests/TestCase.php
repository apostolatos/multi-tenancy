<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;
    use \Illuminate\Foundation\Testing\DatabaseTruncation;

    protected function migrateFreshUsing(): array
    {
        return ['--database' => 'tenant', '--path' => 'database/migrations/tenant'];
    }
}
