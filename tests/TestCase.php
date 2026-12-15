<?php

abstract class TestCase extends Laravel\Lumen\Testing\TestCase
{

    use Laravel\Lumen\Testing\DatabaseMigrations;
    use Laravel\Lumen\Testing\DatabaseTransactions;

    /** Send a valid token with every request unless a test turns it off. */
    protected bool $authenticated = true;

    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        if ($this->authenticated) {
            $server += ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->token()];
        }

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    protected function token(array $claims = [], ?string $secret = null, string $algorithm = 'HS256'): string
    {
        return Firebase\JWT\JWT::encode(
            $claims + ['user_id' => 1, 'exp' => time() + 60],
            $secret ?? env('JWT_SECRET_KEY'),
            $algorithm
        );
    }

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
