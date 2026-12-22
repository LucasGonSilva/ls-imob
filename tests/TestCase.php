<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Env;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        // O contêiner define APP_ENV e o banco em $_SERVER. O PHPUnit atualiza $_ENV,
        // mas o Laravel fica com o valor antigo se o repositório já tiver sido lido.
        foreach ($_ENV as $key => $value) {
            if (is_string($value) && ($_SERVER[$key] ?? null) !== $value) {
                $_SERVER[$key] = $value;
            }
        }

        Env::enablePutenv();

        parent::setUp();
    }
}
