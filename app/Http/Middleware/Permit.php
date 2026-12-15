<?php

namespace App\Http\Middleware;

use App\Services\PermissionStore;
use Closure;

/** `can:<permission>` on a route. Runs after `auth`. */
class Permit
{
    public function __construct(private PermissionStore $store)
    {
    }

    public function handle($request, Closure $next, string $permission)
    {
        $permissions = $this->store->permissionsFor($request->user()->getAuthIdentifier());

        if ($permissions === null) {
            return $this->refuse(401, 'Unauthorized');
        }
        if (!in_array($permission, $permissions, true)) {
            return $this->refuse(403, 'Forbidden');
        }

        return $next($request);
    }

    private function refuse(int $status, string $message)
    {
        return response()->json(['errors' => [['status' => $status, 'message' => $message]]], $status);
    }
}
