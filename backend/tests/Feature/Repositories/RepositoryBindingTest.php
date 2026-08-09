<?php

namespace Tests\Feature\Repositories;

use App\Repositories\CategoryRepository;
use App\Repositories\CollectionRepository;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\CollectionRepositoryInterface;
use App\Repositories\Contracts\CouponRepositoryInterface;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\ReviewRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\CouponRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use App\Repositories\ReviewRepository;
use App\Repositories\UserRepository;
use Tests\TestCase;

class RepositoryBindingTest extends TestCase
{
    public function test_all_interfaces_resolve_to_their_implementations(): void
    {
        $this->assertInstanceOf(ProductRepository::class, app(ProductRepositoryInterface::class));
        $this->assertInstanceOf(OrderRepository::class, app(OrderRepositoryInterface::class));
        $this->assertInstanceOf(ReviewRepository::class, app(ReviewRepositoryInterface::class));
        $this->assertInstanceOf(CouponRepository::class, app(CouponRepositoryInterface::class));
        $this->assertInstanceOf(UserRepository::class, app(UserRepositoryInterface::class));
        $this->assertInstanceOf(CategoryRepository::class, app(CategoryRepositoryInterface::class));
        $this->assertInstanceOf(CollectionRepository::class, app(CollectionRepositoryInterface::class));
    }
}
