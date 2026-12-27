<?php

namespace App\Http\Middleware;

use App\Domain\Exceptions\UnauthorizedActionException;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->isAdmin() || ! $user->is_active) {
            throw new UnauthorizedActionException('غير مصرح لك بالوصول إلى لوحة الإدارة');
        }

        return $next($request);
    }
}
