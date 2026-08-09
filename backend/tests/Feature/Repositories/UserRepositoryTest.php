<?php

namespace Tests\Feature\Repositories;

use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\UserRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Repositories\Concerns\CreatesTestData;
use Tests\TestCase;

class UserRepositoryTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    private UserRepository $repo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repo = app(UserRepositoryInterface::class);
    }

    public function test_find_by_email(): void
    {
        $user = $this->makeUser('login@test.local');

        $this->assertSame($user->id, $this->repo->findByEmail('login@test.local')?->id);
        $this->assertNull($this->repo->findByEmail('missing@test.local'));
    }

    public function test_paginate_customers_excludes_admins_and_searches(): void
    {
        $this->makeUser('customer-a@test.local', ['name' => 'Maya Hassan']);
        $this->makeUser('customer-b@test.local', ['name' => 'Omar Ali']);

        $admin = $this->makeUser('admin@test.local', ['name' => 'Store Admin']);
        $admin->role = 'admin';
        $admin->save();

        $all = $this->repo->paginateCustomers(null);
        $this->assertSame(2, $all->total()); // الأدمن غير مشمول

        $byName = $this->repo->paginateCustomers('Maya');
        $this->assertSame(1, $byName->total());
        $this->assertSame('customer-a@test.local', $byName->items()[0]->email);

        $byEmail = $this->repo->paginateCustomers('customer-b');
        $this->assertSame(1, $byEmail->total());
    }

    public function test_count_customers(): void
    {
        $this->makeUser('c1@test.local');
        $this->makeUser('c2@test.local');

        $admin = $this->makeUser('admin2@test.local');
        $admin->role = 'admin';
        $admin->save();

        $this->assertSame(2, $this->repo->countCustomers());
    }
}
