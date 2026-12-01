<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return ApiResponse::error('غير مصرح بالوصول — يرجى تسجيل الدخول.', 401);
        }

        if (! in_array($user->role, $roles, true)) {
            return ApiResponse::error('غير مصرح لك بالوصول إلى هذا المورد.', 403);
        }

        return $next($request);
    }
}
