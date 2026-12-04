<?php

namespace Tests;

use App\Models\User;
use App\Models\Product;
use App\Models\Variant;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected User $customer;
    protected Product $product;
    protected Variant $variant;
    
    public function createApplication()
    {
        $app = parent::createApplication();

        $connection = $app['config']->get('database.default');

        $database = $app['config']->get(
            "database.connections.{$connection}.database"
        );

        if (
            !$app->environment('testing') ||
            $connection !== 'mysql' ||
            $database !== 'sienna_testing' ||
            $app['config']->get('database.connections.mysql.url')
        ) {
            throw new RuntimeException(
                'Las pruebas deben ejecutarse exclusivamente en sienna_testing.'
            );
        }

        return $app;
    }
}