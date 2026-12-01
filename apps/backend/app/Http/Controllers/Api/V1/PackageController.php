<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PackageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $audience = $request->query('audience', 'individual');

        $packages = Package::query()
            ->where('is_active', true)
            ->when(in_array($audience, ['individual', 'school'], true), fn ($q) => $q->where('audience', $audience))
            ->orderBy('price')
            ->get()
            ->map(fn (Package $pkg) => [
                'id' => $pkg->id,
                'name' => $pkg->name,
                'description' => $pkg->description,
                'audience' => $pkg->audience,
                'duration_type' => $pkg->duration_type,
                'duration_value' => $pkg->duration_value,
                'age_groups' => $pkg->age_groups,
                'price' => (float) $pkg->price,
                'currency' => $pkg->currency,
                'manual_renewal_only' => true,
            ]);

        return ApiResponse::success([
            'packages' => $packages,
            'policy' => [
                'manual_renewal_only' => true,
                'supported_gateways' => ['moyasar', 'streampay'],
            ],
        ], 'تم جلب الباقات بنجاح');
    }
}
