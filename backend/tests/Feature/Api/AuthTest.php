<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Api\Concerns\InteractsWithApi;
use Tests\Feature\Repositories\Concerns\CreatesTestData;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase, CreatesTestData, InteractsWithApi;

    public function test_register_creates_customer_and_returns_token(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'Maya Hassan',
            'email' => 'maya@example.com',
            'phone' => '01012345678',
            'password' => 'strongpass123',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('user.email', 'maya@example.com')
            ->assertJsonPath('user.role', 'customer')
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']]);

        // الدور customer دائمًا — لا يمكن للعميل تحديد role
        $this->assertSame('customer', User::where('email', 'maya@example.com')->first()->role);
    }

    public function test_register_rejects_role_and_sensitive_fields(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'Hacker',
            'email' => 'hacker@example.com',
            'password' => 'strongpass123',
            'role' => 'admin',                    // ← يحاول الترقية
            'password_hash' => 'raw-hash-value',  // ← يحاول حقن هاش
        ]);

        $response->assertStatus(201);
        $user = User::where('email', 'hacker@example.com')->first();
        $this->assertSame('customer', $user->role); // لم تتغير
        $this->assertNotSame('raw-hash-value', $user->password_hash); // الهاش الحقيقي فقط
        $this->assertTrue(password_verify('strongpass123', $user->password_hash));
    }

    public function test_register_validation_fails_on_weak_password_and_duplicate_email(): void
    {
        $this->postJson('/api/v1/register', ['name' => 'A', 'email' => 'weak@example.com', 'password' => 'short'])
            ->assertStatus(422);

        $this->makeCustomer('dup@example.com');
        $this->postJson('/api/v1/register', ['name' => 'B', 'email' => 'dup@example.com', 'password' => 'strongpass123'])
            ->assertStatus(422);
    }

    public function test_login_success_and_wrong_credentials(): void
    {
        $this->makeCustomer('login@test.local');

        // ناجح
        $this->postJson('/api/v1/login', ['email' => 'login@test.local', 'password' => 'password123'])
            ->assertOk()
            ->assertJsonStructure(['token', 'user']);

        // كلمة مرور خاطئة → 422 برسالة عامة (لا تكشف صحة الإيميل)
        $this->postJson('/api/v1/login', ['email' => 'login@test.local', 'password' => 'wrong'])
            ->assertStatus(422)
            ->assertJsonStructure(['message', 'errors' => ['email']]);

        // إيميل غير موجود → نفس 422
        $this->postJson('/api/v1/login', ['email' => 'ghost@test.local', 'password' => 'whatever'])
            ->assertStatus(422);
    }

    public function test_admin_can_login_and_gets_admin_role(): void
    {
        $this->makeAdmin();

        $response = $this->postJson('/api/v1/login', ['email' => 'admin@lesouvenir.local', 'password' => 'admin-password']);

        $response->assertOk()->assertJsonPath('user.role', 'admin');
    }

    public function test_me_and_logout(): void
    {
        $customer = $this->makeCustomer('me@test.local');

        // me بدون توكن → 401 (قبل أي مصادقة في هذا الاختبار — الـapp يتشارك الحالة بين الطلبات)
        $this->getJson('/api/v1/me')->assertStatus(401);

        $token = $this->apiLogin('me@test.local', 'password123');

        // me بالتوكن
        $this->getJson('/api/v1/me', ['Authorization' => "Bearer {$token}"])
            ->assertOk()
            ->assertJsonPath('data.email', 'me@test.local');

        // logout — التوكن حُذف من الـDB
        $this->postJson('/api/v1/logout', [], ['Authorization' => "Bearer {$token}"])
            ->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);

        // في الاختبارات يُشارك الـapp حالة الـguards بين الطلبات (عكس Production
        // بمعالجة مستقلة لكل طلب) — forgetGuards يحاكي طلبًا جديدًا بلا حالة مخزنة.
        $this->app['auth']->forgetGuards();

        // التوكن أُلغي — me التالي 401
        $this->getJson('/api/v1/me', ['Authorization' => "Bearer {$token}"])->assertStatus(401);
    }

    public function test_guest_cannot_access_protected_endpoints(): void
    {
        $this->getJson('/api/v1/orders')->assertStatus(401);
        $this->getJson('/api/v1/wishlist')->assertStatus(401);
        $this->postJson('/api/v1/reviews', ['product_id' => 1, 'rating' => 5, 'body' => 'x'])->assertStatus(401);
        $this->getJson('/api/v1/profile')->assertStatus(401);
    }

    public function test_register_never_creates_admin(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'Sneaky',
            'email' => 'sneaky@example.com',
            'password' => 'strongpass123',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('users', ['email' => 'sneaky@example.com', 'role' => 'customer']);
    }
}
