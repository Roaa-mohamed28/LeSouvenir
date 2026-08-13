<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * إنشاء حساب الأدمن بشكل آمن.
 *
 * القاعدة الأمنية (DATABASE_DESIGN.md §1.3): لا تُكتب بيانات الأدمن في الكود.
 * تُقرأ من متغيرات البيئة ADMIN_NAME / ADMIN_EMAIL / ADMIN_PASSWORD (في .env فقط).
 * إذا لم تكن معرّفة: نولّد كلمة مرور عشوائية قوية ونطبعها مرة واحدة في الطرفية.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $name = env('ADMIN_NAME');
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (! $name || ! $email || ! $password) {
            $name = $name ?: 'Le Souvenir Admin';
            $email = $email ?: 'admin@lesouvenir.local';
            $password = Str::password(24);

            $this->command?->warn('ADMIN_* لم تُعرَّف في .env — تم توليد كلمة مرور عشوائية:');
            $this->command?->info("    email:    {$email}");
            $this->command?->info("    password: {$password}");
            $this->command?->warn('احفظها الآن — لن تظهر مرة أخرى.');
        }

        DB::table('users')->updateOrInsert(
            ['email' => Str::lower($email)],
            [
                'name' => $name,
                'password_hash' => Hash::make($password),
                'role' => 'admin',
                'email_verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}
