<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Api\Concerns\InteractsWithApi;
use Tests\Feature\Repositories\Concerns\CreatesTestData;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase, CreatesTestData, InteractsWithApi;

    public function test_customer_cannot_access_admin_endpoints(): void
    {
        $customer = $this->makeCustomer();
        $this->actingAsCustomer($customer);

        $this->getJson('/api/v1/admin/products')->assertStatus(403);
        $this->getJson('/api/v1/admin/orders')->assertStatus(403);
        $this->getJson('/api/v1/admin/customers')->assertStatus(403);
        $this->postJson('/api/v1/admin/categories', ['name' => 'X'])->assertStatus(403);
        $this->getJson('/api/v1/admin/audit-logs')->assertStatus(403);
    }

    public function test_guest_cannot_access_admin_endpoints(): void
    {
        $this->getJson('/api/v1/admin/products')->assertStatus(401);
        $this->getJson('/api/v1/admin/orders')->assertStatus(401);
    }

    public function test_admin_can_access_admin_endpoints(): void
    {
        $admin = $this->makeAdmin();
        $this->actingAsCustomer($admin);

        $this->getJson('/api/v1/admin/products')->assertOk();
        $this->getJson('/api/v1/admin/orders')->assertOk();
        $this->getJson('/api/v1/admin/audit-logs')->assertOk();
    }

    public function test_customer_cannot_view_another_customers_order_idor(): void
    {
        $owner = $this->makeCustomer('owner@test.local');
        $intruder = $this->makeCustomer('intruder@test.local');

        $order = $this->makeOrder('LS-9001', ['customer_name' => 'Owner']);
        $order->user_id = $owner->id;
        $order->save();

        $this->actingAsCustomer($intruder);
        $this->getJson('/api/v1/orders/'.$order->id)->assertStatus(404); // IDOR → 404 (لا نكشف الوجود)

        $this->actingAsCustomer($owner);
        $this->getJson('/api/v1/orders/'.$order->id)->assertOk()->assertJsonPath('data.order_number', 'LS-9001');
    }

    public function test_customer_order_list_is_scoped_to_self(): void
    {
        $owner = $this->makeCustomer('owner2@test.local');
        $other = $this->makeCustomer('other2@test.local');

        $own = $this->makeOrder('LS-9002');
        $own->user_id = $owner->id;
        $own->save();

        $foreign = $this->makeOrder('LS-9003');
        $foreign->user_id = $other->id;
        $foreign->save();

        $this->actingAsCustomer($owner);
        $response = $this->getJson('/api/v1/orders');

        $response->assertOk();
        $numbers = collect($response->json('data'))->pluck('order_number');
        $this->assertContains('LS-9002', $numbers);
        $this->assertNotContains('LS-9003', $numbers);
    }

    public function test_customer_cannot_modify_another_users_profile(): void
    {
        $victim = $this->makeCustomer('victim@test.local');
        $attacker = $this->makeCustomer('attacker@test.local');

        $this->actingAsCustomer($attacker);

        // المحاولة عبر تمرير user_id — يُتجاهل: التحديث يتم على المستخدم المصادق فقط
        $response = $this->putJson('/api/v1/profile', [
            'name' => 'Hacked',
            'user_id' => $victim->id,
        ]);

        $response->assertOk();
        $this->assertSame('Test Customer', $victim->fresh()->name);
        $this->assertSame('Hacked', $attacker->fresh()->name);
    }

    public function test_customer_wishlist_is_isolated(): void
    {
        $maya = $this->makeCustomer('maya2@test.local');
        $omar = $this->makeCustomer('omar2@test.local');
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'iso-product');

        $this->actingAsCustomer($maya);
        $this->postJson('/api/v1/wishlist', ['product_id' => $product->id])->assertStatus(201);

        $this->actingAsCustomer($omar);
        $list = $this->getJson('/api/v1/wishlist');
        $list->assertOk();
        $this->assertCount(0, $list->json('data'));

        $this->actingAsCustomer($maya);
        $this->assertCount(1, $this->getJson('/api/v1/wishlist')->json('data'));
    }

    public function test_nonexistent_ids_return_404(): void
    {
        $admin = $this->makeAdmin();
        $this->actingAsCustomer($admin);

        $this->getJson('/api/v1/admin/products/999999')->assertStatus(404);
        $this->getJson('/api/v1/admin/orders/999999')->assertStatus(404);
        $this->getJson('/api/v1/products/nonexistent-slug')->assertStatus(404);
    }
}
