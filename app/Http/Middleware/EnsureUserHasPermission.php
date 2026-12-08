<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $requiredPermissions = collect($permissions)
            ->flatMap(fn (string $perm) => preg_split('/[|,]/', $perm) ?: [])
            ->map(fn (string $perm) => trim($perm))
            ->filter()
            ->values()
            ->all();

        if ($requiredPermissions === [] || ! $user->hasPermission($requiredPermissions)) {
            return response()->json([
                'message' => 'Forbidden. You do not have the required permission.',
            ], 403);
        }

        return $next($request);
    }
}
