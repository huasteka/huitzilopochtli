<?php

namespace App\Services;

use Predis\Client;

/** Reads what zacatzontli stores in Redis about a signed-in user. */
class PermissionStore
{
    /** The user's permissions, or null when the user has no session. */
    public function permissionsFor($userId): ?array
    {
        $session = $this->read("auth::{$userId}");

        return $session === null ? null : (json_decode($session, true)['permissions'] ?? []);
    }

    protected function read(string $key): ?string
    {
        return (new Client(env('REDIS_URL') ?: 'redis://localhost:6379'))->get($key);
    }
}
