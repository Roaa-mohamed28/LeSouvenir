<?php

namespace Tests\Feature\Api\Concerns;

use App\Models\Governorate;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

/**
 * InteractsWithApi — أدوات مشتركة لاختبارات الـAPI.
 * تُهيّئ بيانات الـSeed المطلوبة (إعدادات الشحن + محافظة) وتنشئ مستخدمين موثوقين.
 */
trait InteractsWithApi
{
    protected function seedDeliverySettings(): void
    {
        Setting::updateOrInsert(
            ['key' => 'delivery'],
            ['value' => json_encode(['defaultShippingCost' => 65, 'freeShippingAbove' => 500]), 'updated_at' => now()]
        );
    }

    protected function seedGovernorate(string $nameEn = 'Cairo', float $cost = 40.0): Governorate
    {
        return Governorate::create([
            'name_en' => $nameEn,
            'name_ar' => $nameEn,
            'shipping_cost' => $cost,
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    protected function makeCustomer(string $email = 'customer@test.local', array $overrides = []): User
    {
        $user = new User(array_merge([
            'name' => 'Test Customer',
            'email' => $email,
            'phone' => '01012345678',
        ], $overrides));
        $user->password_hash = Hash::make('password123');
        $user->role = 'customer';
        $user->save();

        return $user;
    }

    protected function makeAdmin(string $email = 'admin@lesouvenir.local'): User
    {
        $user = new User([
            'name' => 'Store Admin',
            'email' => $email,
            'phone' => '01000000000',
        ]);
        $user->password_hash = Hash::make('admin-password');
        $user->role = 'admin';
        $user->save();

        return $user;
    }

    /** تسجيل دخول API وإرجاع التوكن. */
    protected function apiLogin(string $email, string $password): string
    {
        $response = $this->postJson('/api/v1/login', [
            'email' => $email,
            'password' => $password,
        ]);
        $response->assertOk();

        return $response->json('token');
    }

    /** التصرف كعميل (Sanctum). */
    protected function actingAsCustomer(User $user): void
    {
        Sanctum::actingAs($user, ['*']);
    }

    protected function checkoutPayload(int $productId, array $overrides = []): array
    {
        return array_merge([
            'items' => [['product_id' => $productId, 'quantity' => 1]],
            'customer' => [
                'name' => 'Maya Hassan',
                'email' => 'maya@example.com',
                'phone' => '01012345678',
                'city' => 'Nasr City',
                'district' => 'District 7',
                'street_address' => '12 Main St',
            ],
            'payment_method' => 'visa',
            'governorate' => 'Cairo',
        ], $overrides);
    }
}
