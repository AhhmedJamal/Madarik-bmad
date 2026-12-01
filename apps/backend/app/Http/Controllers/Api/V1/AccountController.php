<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdateAccountPasswordRequest;
use App\Http\Requests\Account\UpdateAccountProfileRequest;
use App\Models\Account;
use App\Services\Account\AccountLifecycleService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AccountController extends Controller
{
    public function __construct(private readonly AccountLifecycleService $lifecycleService)
    {
    }

    public function show(Request $request): JsonResponse
    {
        /** @var Account $account */
        $account = $request->user();

        return ApiResponse::success($this->formatProfile($account), 'تم جلب بيانات الحساب بنجاح');
    }

    public function update(UpdateAccountProfileRequest $request): JsonResponse
    {
        /** @var Account $account */
        $account = $request->user();
        $validated = $request->validated();

        $updates = [];
        if (array_key_exists('username', $validated)) {
            $updates['username'] = $validated['username'];
        }
        if (array_key_exists('phone', $validated)) {
            $updates['phone'] = $validated['phone'];
        }

        if ($updates !== []) {
            $account->update($updates);
        }

        $account->refresh();

        return ApiResponse::success($this->formatProfile($account), 'تم تحديث بيانات الحساب بنجاح');
    }

    public function updatePassword(UpdateAccountPasswordRequest $request): JsonResponse
    {
        /** @var Account $account */
        $account = $request->user();
        $validated = $request->validated();

        if (! Hash::check($validated['current_password'], $account->password)) {
            return ApiResponse::validationError([
                'current_password' => ['كلمة المرور الحالية غير صحيحة.'],
            ], 'كلمة المرور الحالية غير صحيحة.');
        }

        $currentTokenId = $account->currentAccessToken()?->id;

        DB::transaction(function () use ($account, $validated, $currentTokenId): void {
            $account->update(['password' => Hash::make($validated['password'])]);

            if ($currentTokenId !== null) {
                $account->tokens()->where('id', '!=', $currentTokenId)->delete();
            }
        });

        return ApiResponse::success(null, 'تم تحديث كلمة المرور بنجاح');
    }

    public function deactivate(Request $request): JsonResponse
    {
        /** @var Account $account */
        $account = $request->user();

        $this->lifecycleService->deactivate($account);

        return ApiResponse::success(null, 'تم تعطيل الحساب بنجاح');
    }

    private function formatProfile(Account $account): array
    {
        return [
            'id' => $account->id,
            'username' => $account->username,
            'phone' => $account->phone,
            'role' => $account->role,
            'status' => $account->status,
            'last_active_child_id' => $account->last_active_child_id,
            'badges_count' => $account->badges_count,
        ];
    }
}
