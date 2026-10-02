<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as LaravelTestCase;
use Tests\Support\IsolatedRuntime;

abstract class TestCase extends LaravelTestCase
{
    public function createApplication()
    {
        return IsolatedRuntime::application();
    }
}
