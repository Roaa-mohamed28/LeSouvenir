<?php

namespace Tests\Feature\Repositories;

use App\Repositories\Contracts\ReviewRepositoryInterface;
use App\Repositories\ReviewRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Repositories\Concerns\CreatesTestData;
use Tests\TestCase;

class ReviewRepositoryTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    private ReviewRepository $repo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repo = app(ReviewRepositoryInterface::class);
    }

    public function test_paginate_approved_for_product_excludes_pending(): void
    {
        $cat = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($cat, 'rose-oud');

        // مستخدم مختلف لكل تقييم — القيد الفريد reviews_user_product_unique
        $this->makeReview($product, $this->makeUser('r1@test.local'), 5);
        $this->makeReview($product, $this->makeUser('r2@test.local'), 4);
        $this->makeReview($product, $this->makeUser('r3@test.local'), 3, ['status' => 'pending']);

        $result = $this->repo->paginateApprovedForProduct($product->id);
        $this->assertSame(2, $result->total());
    }

    public function test_rating_summary_computes_avg_and_count_per_product(): void
    {
        $cat = $this->makeCategory('candles');
        $p1 = $this->makeProduct($cat, 'vanilla-noir');
        $p2 = $this->makeProduct($cat, 'oud-musk');
        $u1 = $this->makeUser('u1@test.local');
        $u2 = $this->makeUser('u2@test.local');

        $this->makeReview($p1, $u1, 5);
        $this->makeReview($p1, $u2, 3);

        $hidden = $this->makeReview($p2, $u1, 1);
        $hidden->status = 'hidden';
        $hidden->save();

        $summary = $this->repo->ratingSummaryForProducts([$p1->id, $p2->id]);

        $p1Row = $summary->firstWhere('product_id', $p1->id);
        $this->assertEqualsWithDelta(4.0, (float) $p1Row->avg_rating, 0.001);
        $this->assertSame(2, (int) $p1Row->review_count);

        // الحالة hidden لا تُحتسب
        $this->assertNull($summary->firstWhere('product_id', $p2->id));
    }

    public function test_find_for_user_and_product(): void
    {
        $cat = $this->makeCategory('burners');
        $product = $this->makeProduct($cat, 'ceramic-burner');
        $user = $this->makeUser('unique@test.local');

        $review = $this->makeReview($product, $user, 4);

        $this->assertSame($review->id, $this->repo->findForUserAndProduct($user->id, $product->id)?->id);
        $this->assertNull($this->repo->findForUserAndProduct($user->id, 999999));
    }

    public function test_paginate_admin_filters_by_status(): void
    {
        $cat = $this->makeCategory('gift-sets');
        $product = $this->makeProduct($cat, 'gift-set');

        $this->makeReview($product, $this->makeUser('a1@test.local'), 5);
        $this->makeReview($product, $this->makeUser('a2@test.local'), 5);
        $this->makeReview($product, $this->makeUser('a3@test.local'), 2, ['status' => 'pending']);

        $this->assertSame(2, $this->repo->paginateAdmin('approved')->total());
        $this->assertSame(1, $this->repo->paginateAdmin('pending')->total());
        $this->assertSame(3, $this->repo->paginateAdmin(null)->total());
    }
}
