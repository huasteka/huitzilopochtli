<?php

abstract class TestCase extends Laravel\Lumen\Testing\TestCase
{

    use Laravel\Lumen\Testing\DatabaseMigrations;
    use Laravel\Lumen\Testing\DatabaseTransactions;

    /**
     * Creates the application.
     *
     * @return \Laravel\Lumen\Application
     */
    public function createApplication(): \Laravel\Lumen\Application
    {
        return require __DIR__.'/../bootstrap/app.php';
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        // Lumen registers these on every application instance and never removes them.
        restore_error_handler();
        restore_exception_handler();
    }

    protected function convertObjectToArray($object)
    {
        return json_decode(json_encode($object), true);
    }

}
