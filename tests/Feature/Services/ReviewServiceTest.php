<?php

namespace Tests\Feature\Services;

use App\Exceptions\Domain\DomainException;
use App\Services\ReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Repositories\Concerns\CreatesTestData;
use Tests\TestCase;

class ReviewServiceTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    private ReviewService $reviews;

    protected function setUp(): void
    {
        parent::setUp();
        $this->reviews = app(ReviewService::class);
    }

    public function test_create_creates_pending_review_with_author_snapshot(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'reviewed');
        $user = $this->makeUser('reviewer@test.local');

        $review = $this->reviews->create($user->id, $product->id, 'Maya Hassan', 5, 'Amazing scent!');

        $this->assertSame('pending', $review->status);
        $this->assertSame('Maya Hassan', $review->author_name);
        $this->assertSame($user->id, $review->user_id);
        $this->assertSame($product->id, $review->product_id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'review.created', 'entity_type' => 'review']);
    }

    public function test_duplicate_review_for_same_user_and_product_is_rejected(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'once');
        $user = $this->makeUser('once@test.local');

        $this->reviews->create($user->id, $product->id, 'Maya', 5, 'First');

        $this->expectException(DomainException::class);
        $this->reviews->create($user->id, $product->id, 'Maya', 4, 'Second');
    }

    public function test_rating_out_of_range_is_rejected(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'rate-me');
        $user = $this->makeUser('rate@test.local');

        $rejected = 0;
        foreach ([0, 6] as $rating) {
            try {
                $this->reviews->create($user->id, $product->id, 'Maya', $rating, 'Body');
                $this->fail("Rating {$rating} should have been rejected.");
            } catch (DomainException) {
                $rejected++;
            }
        }

        $this->assertSame(2, $rejected);
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_moderate_and_approved_filtering(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'moderate');
        $user = $this->makeUser('mod@test.local');

        $review = $this->reviews->create($user->id, $product->id, 'Maya', 4, 'Nice');

        // pending غير ظاهر في قائمة المتجر
        $this->assertSame(0, $this->reviews->paginateApprovedForProduct($product->id)->total());

        $this->reviews->moderate($review->id, 'approved');

        // approved ظاهر
        $page = $this->reviews->paginateApprovedForProduct($product->id);
        $this->assertSame(1, $page->total());
        $this->assertSame('approved', $review->fresh()->status);

        $this->assertDatabaseHas('audit_logs', ['action' => 'review.status_changed']);

        // حالة غير صالحة
        $this->expectException(DomainException::class);
        $this->reviews->moderate($review->id, 'spam');
    }

    public function test_delete_removes_review(): void
    {
        $category = $this->makeCategory('wax-melts');
        $product = $this->makeProduct($category, 'delete-review');
        $user = $this->makeUser('del@test.local');

        $review = $this->reviews->create($user->id, $product->id, 'Maya', 3, 'Okay');

        $this->reviews->delete($review->id);

        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'review.deleted']);
    }
}
