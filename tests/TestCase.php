<?php

namespace audunru\MonologNtfy\Tests;

use audunru\MonologNtfy\MonologNtfyProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * @SuppressWarnings("unused")
     */
    protected function getPackageProviders($app)
    {
        return [MonologNtfyProvider::class];
    }
}
