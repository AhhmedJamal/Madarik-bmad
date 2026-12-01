<?php

namespace App\Http\Middleware;

use App\Models\Child;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveChildOwnership
{
    public function handle(Request $request, Closure $next): Response
    {
        $account = $request->user();

        if (! $account) {
            return ApiResponse::error('غير مصرح بالوصول — يرجى تسجيل الدخول.', 401);
        }

        if ($account->role !== 'parent') {
            return $next($request);
        }

        $childId = $request->header('X-Active-Child-Id') ?? $account->last_active_child_id;

        if (! $childId) {
            return ApiResponse::error('يرجى تحديد الطفل النشط للمتابعة.', 403);
        }

        $child = Child::query()->find($childId);

        if (! $child) {
            return ApiResponse::error('حساب الطفل غير موجود.', 404);
        }

        if ((int) $child->account_id !== (int) $account->id || $child->status !== 'active') {
            return ApiResponse::error('غير مصرح لك بالوصول إلى بيانات هذا الطفل.', 403);
        }

        $request->attributes->set('active_child', $child);

        return $next($request);
    }
}
