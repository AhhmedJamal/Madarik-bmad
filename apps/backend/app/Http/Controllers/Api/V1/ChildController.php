<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Child\StoreChildRequest;
use App\Http\Requests\Child\UpdateChildRequest;
use App\Models\Child;
use App\Models\Subscription;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ChildController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $children = Child::query()
            ->where('account_id', $request->user()->id)
            ->orderBy('id')
            ->get();

        return ApiResponse::success($children, 'تم جلب قائمة الأطفال بنجاح');
    }

    public function show(Child $child): JsonResponse
    {
        Gate::authorize('view', $child);

        return ApiResponse::success($child, 'تم جلب بيانات الطفل بنجاح');
    }

    public function store(StoreChildRequest $request): JsonResponse
    {
        $account = $request->user();

        $activeSub = Subscription::query()
            ->with('package')
            ->where('account_id', $account->id)
            ->whereIn('status', ['active', 'lifetime'])
            ->where(function ($q): void {
                $q->whereNull('ends_at')->orWhere('ends_at', '>', now());
            })
            ->latest('id')
            ->first();

        if (! $activeSub) {
            return ApiResponse::error('يرجى الاشتراك في باقة أولاً قبل إضافة الأطفال.', 403);
        }

        $validated = $request->validated();

        $child = Child::create([
            'account_id' => $account->id,
            'name' => $validated['name'],
            'date_of_birth' => $validated['date_of_birth'],
            'gender' => $validated['gender'],
            'status' => 'active',
        ]);

        $account->update(['last_active_child_id' => $child->id]);

        $packageAgeGroups = $activeSub->package?->age_groups ?? [];
        $ageMismatch = ! in_array($child->age_group, $packageAgeGroups, true);

        return ApiResponse::success([
            'child' => $child,
            'age_mismatch_warning' => $ageMismatch
                ? 'عمر الطفل لا يتوافق مع الفئة العمرية للباقة المدفوعة. سيتم عرض القصص التابعة للباقة المدفوعة فقط.'
                : null,
        ], 'تم إنشاء حساب الطفل بنجاح', 201);
    }

    public function update(UpdateChildRequest $request, Child $child): JsonResponse
    {
        Gate::authorize('update', $child);

        $child->update($request->validated());

        return ApiResponse::success($child->fresh(), 'تم تحديث بيانات الطفل بنجاح');
    }

    public function toggleStatus(Request $request, Child $child): JsonResponse
    {
        Gate::authorize('toggle', $child);

        $account = $request->user();
        if ($account->status === 'deactivated') {
            return ApiResponse::error('لا يمكن تعديل حالة الطفل بينما الحساب الأساسي معطل.', 403);
        }

        $targetStatus = $request->has('is_active')
            ? ($request->boolean('is_active') ? 'active' : 'deactivated')
            : ($request->input('status') ?? ($child->status === 'active' ? 'deactivated' : 'active'));

        if (! in_array($targetStatus, ['active', 'deactivated'], true)) {
            return ApiResponse::validationError(['status' => ['حالة الطفل غير صالحة.']]);
        }

        $child->update(['status' => $targetStatus]);

        if ($targetStatus === 'deactivated' && (int) $account->last_active_child_id === (int) $child->id) {
            $account->update(['last_active_child_id' => null]);
        }

        return ApiResponse::success($child->fresh(), 'تم تحديث حالة الطفل بنجاح');
    }

    public function switchChild(Request $request, Child $child): JsonResponse
    {
        Gate::authorize('view', $child);

        if ($child->status !== 'active') {
            return ApiResponse::error('لا يمكن التبديل إلى حساب طفل معطل.', 422);
        }

        $request->user()->update(['last_active_child_id' => $child->id]);

        return ApiResponse::success([
            'id' => $child->id,
            'name' => $child->name,
            'age' => $child->age,
            'age_group' => $child->age_group,
            'badges_count' => $child->badges_count,
            'is_active' => $child->is_active,
        ], 'تم التبديل إلى حساب الطفل بنجاح');
    }
}
