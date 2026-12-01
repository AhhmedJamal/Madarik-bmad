<?php

namespace Database\Seeders;

use App\Models\Package;
use Illuminate\Database\Seeder;

class PackageSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            [
                'name' => 'باقة القارئ الصغير',
                'description' => 'وصول كامل لقصص واختبارات الفئة العمرية التأسيسية (5-9 سنوات).',
                'audience' => 'individual',
                'duration_type' => 'months',
                'duration_value' => 1,
                'age_groups' => ['5-9'],
                'price' => 49.00,
                'currency' => 'SAR',
                'is_active' => true,
            ],
            [
                'name' => 'باقة المستكشف السنوية',
                'description' => 'قصص متدرجة واختبارات شاملة مع نظام الأوسمة للفئة العمرية (10-12 سنة).',
                'audience' => 'individual',
                'duration_type' => 'years',
                'duration_value' => 1,
                'age_groups' => ['10-12'],
                'price' => 399.00,
                'currency' => 'SAR',
                'is_active' => true,
            ],
            [
                'name' => 'باقة النخبة مدى الحياة',
                'description' => 'اشتراك دائم بدون انتهاء للفئة العمرية (13-15 سنة).',
                'audience' => 'individual',
                'duration_type' => 'lifetime',
                'duration_value' => null,
                'age_groups' => ['13-15'],
                'price' => 1299.00,
                'currency' => 'SAR',
                'is_active' => true,
            ],
        ];

        foreach ($packages as $pkg) {
            Package::query()->updateOrCreate(
                ['name' => $pkg['name']],
                $pkg
            );
        }
    }
}
