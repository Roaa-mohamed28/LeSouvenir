<?php

namespace Tests\Feature\Api;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Api\Concerns\InteractsWithApi;
use Tests\Feature\Repositories\Concerns\CreatesTestData;
use Tests\TestCase;

/**
 * اختبارات endpoints دعم الـFrontend integration:
 *  - رفع صورة منتج (أدمن) — MIME/حجم آمن + تخزين public.
 *  - إحصاءات العملاء في قائمة الأدمن (orders_count/total_spent).
 *  - حارس proof_path (لا traversal ولا مسارات اعتباطية).
 */
class IntegrationSupportTest extends TestCase
{
    use RefreshDatabase, CreatesTestData, InteractsWithApi;

    public function test_admin_can_upload_product_image_to_public_disk(): void
    {
        Storage::fake('public');
        $admin = $this->makeAdmin();
        $this->actingAsCustomer($admin);

        $file = UploadedFile::fake()->image('product.jpg', 400, 500);

        $response = $this->postJson('/api/v1/admin/uploads/product-image', [
            'image' => $file,
        ]);

        $response->assertStatus(201);
        $path = $response->json('path');
        $this->assertStringStartsWith('products/', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_customer_cannot_upload_product_image(): void
    {
        Storage::fake('public');
        $customer = $this->makeCustomer();
        $this->actingAsCustomer($customer);

        $this->postJson('/api/v1/admin/uploads/product-image', [
            'image' => UploadedFile::fake()->image('x.jpg'),
        ])->assertStatus(403);
    }

    public function test_upload_product_image_rejects_executable_and_oversized_files(): void
    {
        Storage::fake('public');
        $admin = $this->makeAdmin();
        $this->actingAsCustomer($admin);

        // امتداد غير صورة
        $this->postJson('/api/v1/admin/uploads/product-image', [
            'image' => UploadedFile::fake()->create('shell.php', 10),
        ])->assertStatus(422);

        // أكبر من 4MB
        $this->postJson('/api/v1/admin/uploads/product-image', [
            'image' => UploadedFile::fake()->image('big.jpg')->size(5000),
        ])->assertStatus(422);
    }

    public function test_admin_customers_include_order_stats(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'rose-wax-melt', ['price' => 10.00]);
        $customer = $this->makeCustomer('stats@test.local');

        $order = $this->makeOrder('LS-STATS');
        $order->user_id = $customer->id; // خارج fillable عمدًا — إسناد مباشر (كـCheckout)
        $order->total = 120.00;
        $order->save();

        $admin = $this->makeAdmin();
        $this->actingAsCustomer($admin);

        $this->getJson('/api/v1/admin/customers?per_page=50')
            ->assertOk()
            ->assertJsonPath('data.0.email', 'stats@test.local')
            ->assertJsonPath('data.0.orders_count', 1)
            ->assertJsonPath('data.0.total_spent', 120); // JSON يكود 120.0 كـ 120
    }

    public function test_checkout_rejects_traversal_proof_path(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'rose-wax-melt');

        $this->postJson('/api/v1/checkout', $this->checkoutPayload($product->id, [
            'payment_method' => 'instapay',
            'proof_path' => '../../etc/passwd.jpg',
        ]))->assertStatus(422);

        // مسار اعتباطي (ليس من طبقة الرفع) يُرفض أيضًا
        $this->postJson('/api/v1/checkout', $this->checkoutPayload($product->id, [
            'payment_method' => 'instapay',
            'proof_path' => 'https://evil.example/x.png',
        ]))->assertStatus(422);
    }
}
