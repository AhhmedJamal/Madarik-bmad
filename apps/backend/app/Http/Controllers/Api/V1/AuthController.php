<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Models\Account;
use App\Services\Auth\OtpService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(private readonly OtpService $otpService)
    {
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $account = DB::transaction(function () use ($validated): Account {
            $account = Account::create([
                'username' => $validated['username'],
                'phone' => $validated['phone'],
                'password' => $validated['password'],
                'role' => 'free_client',
                'status' => 'active',
            ]);

            $this->otpService->issue($account->phone, 'register');

            return $account;
        });

        return ApiResponse::success([
            'username' => $account->username,
            'phone' => $account->phone,
            'role' => $account->role,
        ], 'تم إنشاء الحساب وإرسال رمز التحقق بنجاح', 201);
    }

    public function verifyOtp(VerifyOtpRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $purpose = $validated['purpose'] ?? 'register';

        $account = Account::query()->where('phone', $validated['phone'])->first();

        if (! $account || ! $this->otpService->verify($validated['phone'], $purpose, $validated['code'])) {
            return ApiResponse::validationError([
                'code' => ['الرمز غير صحيح أو منتهي الصلاحية.'],
            ], 'الرمز غير صحيح أو منتهي الصلاحية.');
        }

        if ($account->phone_verified_at === null) {
            $account->update(['phone_verified_at' => now()]);
        }

        $token = $account->createToken('auth-token')->plainTextToken;

        return ApiResponse::success([
            'token' => $token,
            'account' => $this->formatAccount($account),
        ], 'تم التحقق من رقم الهاتف بنجاح');
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $identifier = $validated['identifier'];

        $account = Account::query()
            ->where('phone', $identifier)
            ->orWhere('username', $identifier)
            ->first();

        if (! $account || ! Hash::check($validated['password'], $account->password)) {
            return ApiResponse::error('رقم الهاتف أو الرقم السري غير صحيح.', 401);
        }

        if ($account->status === 'suspended') {
            return ApiResponse::error('الحساب موقوف — تواصل مع الدعم.', 403);
        }

        if ($account->status === 'deactivated') {
            return ApiResponse::error('الحساب معطل — يرجى التواصل مع الدعم.', 403);
        }

        $token = $account->createToken('auth-token')->plainTextToken;

        return ApiResponse::success([
            'token' => $token,
            'redirect_target' => $this->resolveRedirectTarget($account),
            'account' => $this->formatAccount($account),
        ], 'تم تسجيل الدخول بنجاح');
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $phone = $request->validated()['phone'];
        $account = Account::query()->where('phone', $phone)->first();

        if (! $account) {
            return ApiResponse::error('رقم الهاتف غير مسجل.', 404);
        }

        $this->otpService->issue($account->phone, 'password_reset');

        return ApiResponse::success(['phone' => $account->phone], 'تم إرسال رمز استعادة الرقم السري بنجاح');
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $account = Account::query()->where('phone', $validated['phone'])->first();

        if (! $account || ! $this->otpService->verify($validated['phone'], 'password_reset', $validated['code'])) {
            return ApiResponse::validationError([
                'code' => ['الرمز غير صحيح أو منتهي الصلاحية.'],
            ], 'الرمز غير صحيح أو منتهي الصلاحية.');
        }

        DB::transaction(function () use ($account, $validated): void {
            $account->update(['password' => Hash::make($validated['password'])]);
            $account->tokens()->delete();
        });

        return ApiResponse::success(null, 'تم إعادة تعيين الرقم السري بنجاح');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return ApiResponse::success(null, 'تم تسجيل الخروج بنجاح');
    }

    private function formatAccount(Account $account): array
    {
        return [
            'id' => $account->id,
            'username' => $account->username,
            'phone' => $account->phone,
            'role' => $account->role,
            'status' => $account->status,
            'last_active_child_id' => $account->last_active_child_id,
        ];
    }

    private function resolveRedirectTarget(Account $account): string
    {
        return match ($account->role) {
            'free_client' => '/packages',
            'school_student' => '/stories',
            'admin' => '/admin',
            'parent' => match ($account->children()->where('status', 'active')->count()) {
                0 => '/children/new',
                1 => '/dashboard',
                default => '/select-child',
            },
            default => '/dashboard',
        };
    }
}
