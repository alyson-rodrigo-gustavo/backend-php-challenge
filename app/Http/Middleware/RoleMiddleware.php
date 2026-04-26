<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;

class RoleMiddleware
{
    /**
     * Verifica se o usuário autenticado possui uma das roles permitidas.
     *
     * Uso nas rotas: ->middleware('role:ADMIN') ou ->middleware('role:ADMIN,USER')
     *
     * BUG INTENCIONAL: A comparação de roles está invertida (usa != ao invés de ==)
     * O candidato deve identificar e corrigir este erro.
     */
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = auth('api')->user();

        if (!$user) {
            throw new AuthenticationException('Unauthorized');
        }

        if (!in_array($user->role, $roles)) {
            throw new AuthorizationException('Access Denied');
        }

        return $next($request);
    }
}
