<?php

namespace Tests\Feature\Services;

use App\Services\CustomerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Repositories\Concerns\CreatesTestData;
use Tests\TestCase;

class CustomerServiceTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    private CustomerService $customers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->customers = app(CustomerService::class);
    }

    public function test_paginate_returns_customers_only_and_searches(): void
    {
        $this->makeUser('customer1@test.local', ['name' => 'Maya Hassan']);
        $this->makeUser('customer2@test.local', ['name' => 'Omar Ali']);

        // أدمن — يجب ألا يظهر في قائمة العملاء
        $admin = $this->makeUser('admin@lesouvenir.local');
        $admin->role = 'admin';
        $admin->save();

        $this->assertSame(2, $this->customers->countCustomers());
        $this->assertSame(2, $this->customers->paginate(null)->total());

        $search = $this->customers->paginate('Maya');
        $this->assertSame(1, $search->total());
        $this->assertSame('Maya Hassan', $search->first()->name);
    }

    public function test_find_and_orders(): void
    {
        $user = $this->makeUser('orders@test.local');
        $order = $this->makeOrder('LS-4001', ['customer_name' => 'Omar']);
        $order->user_id = $user->id;
        $order->save();

        $this->assertSame($user->id, $this->customers->find($user->id)?->id);
        $this->assertSame(1, $this->customers->orders($user->id)->total());
        $this->assertSame('LS-4001', $this->customers->orders($user->id)->first()->order_number);
    }
}
