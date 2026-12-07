<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Restringe o acesso da rota aos papéis RBAC informados.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(401, 'Autenticação necessária.');
        }

        $allowedRoles = array_values(array_filter(array_map(
            static fn (string $role): string => strtoupper(trim($role)),
            $roles
        )));

        $userRole = strtoupper((string) ($user->role?->value ?? ''));

        if ($allowedRoles === [] || ! in_array($userRole, $allowedRoles, true)) {
            $message = 'Acesso negado. Esta área é restrita a administradores.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 403);
            }

            abort(403, $message);
        }

        return $next($request);
    }
}
