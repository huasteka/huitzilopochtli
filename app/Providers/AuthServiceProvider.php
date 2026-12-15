<?php

namespace App\Providers;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Accepts the HS256 tokens that zacatzontli issues. Both services must share JWT_SECRET_KEY.
     */
    public function boot()
    {
        $this->app['auth']->viaRequest('api', function ($request) {
            $secret = env('JWT_SECRET_KEY') ?: throw new \RuntimeException('JWT_SECRET_KEY is not set');
            $token = $request->bearerToken();
            if (!$token) {
                return null;
            }

            try {
                $claims = JWT::decode($token, new Key($secret, 'HS256'));
            } catch (\UnexpectedValueException | \DomainException | \InvalidArgumentException) {
                return null;
            }

            // the library only checks `exp` when the token has one
            if (!isset($claims->user_id, $claims->exp)) {
                return null;
            }

            return new GenericUser(['id' => $claims->user_id]);
        });
    }
}
