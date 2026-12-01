<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Notification;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var Account $account */
        $account = $request->user();

        $validated = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $perPage = (int) ($validated['per_page'] ?? 20);

        $paginated = Notification::query()
            ->where('account_id', $account->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        $unreadCount = Notification::query()
            ->where('account_id', $account->id)
            ->whereNull('read_at')
            ->count();

        $items = $paginated->getCollection()->map(fn (Notification $n) => $this->formatNotification($n))->values();

        return ApiResponse::success([
            'unread_count' => $unreadCount,
            'notifications' => $items,
        ], 'تم جلب الإشعارات بنجاح', 200, [
            'current_page' => $paginated->currentPage(),
            'last_page' => $paginated->lastPage(),
            'per_page' => $paginated->perPage(),
            'total' => $paginated->total(),
        ]);
    }

    public function markAsRead(Request $request, Notification $notification): JsonResponse
    {
        /** @var Account $account */
        $account = $request->user();

        if (Gate::forUser($account)->denies('update', $notification)) {
            return ApiResponse::error('غير مصرح لك بالوصول إلى هذا الإشعار.', 403);
        }

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        $unreadCount = Notification::query()
            ->where('account_id', $account->id)
            ->whereNull('read_at')
            ->count();

        return ApiResponse::success([
            'notification' => $this->formatNotification($notification->fresh()),
            'unread_count' => $unreadCount,
        ], 'تم تحديد الإشعار كمقروء');
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        /** @var Account $account */
        $account = $request->user();

        Notification::query()
            ->where('account_id', $account->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return ApiResponse::success([
            'unread_count' => 0,
        ], 'تم تحديد جميع الإشعارات كمقروءة');
    }

    private function formatNotification(Notification $notification): array
    {
        return [
            'id' => $notification->id,
            'type' => $notification->type,
            'title' => $notification->title,
            'body' => $notification->body,
            'child_id' => $notification->child_id,
            'is_read' => $notification->read_at !== null,
            'read_at' => $notification->read_at?->toIso8601String(),
            'created_at' => $notification->created_at?->toIso8601String(),
        ];
    }
}
