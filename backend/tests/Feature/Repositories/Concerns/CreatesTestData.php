<?php

namespace Tests\Feature\Repositories\Concerns;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * منشئات بيانات الاختبار — تحترم حماية $fillable في الـModels:
 * الحقول المولّدة خادميًا (order_number/total/user_id/status...) تُضبط بإسناد مباشر
 * كما ستفعل الـServices لاحقًا.
 */
trait CreatesTestData
{
    protected function makeCategory(string $slug = 'test-cat', array $overrides = []): Category
    {
        return Category::create(array_merge([
            'name' => ucfirst(str_replace('-', ' ', $slug)),
            'slug' => $slug,
        ], $overrides));
    }

    protected function makeCollection(string $slug = 'test-collection', array $overrides = []): Collection
    {
        return Collection::create(array_merge([
            'name' => ucfirst(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'type' => 'core',
        ], $overrides));
    }

    protected function makeProduct(Category $category, string $slug, array $overrides = []): Product
    {
        return Product::create(array_merge([
            'category_id' => $category->id,
            'name' => ucfirst(str_replace('-', ' ', $slug)),
            'slug' => $slug,
            'price' => 10.00,
        ], $overrides));
    }

    protected function makeUser(string $email, array $overrides = []): User
    {
        $user = new User(array_merge([
            'name' => 'Test User',
            'email' => $email,
            'phone' => '01000000000',
        ], $overrides));

        // password_hash خارج $fillable — إسناد مباشر (الموقع المقصود) + هاش تلقائي
        $user->password_hash = Hash::make('password');
        $user->save();

        return $user;
    }

    protected function makeOrder(string $orderNumber, array $overrides = []): Order
    {
        $order = new Order(array_merge([
            'customer_name' => 'Test Customer',
            'customer_email' => 'customer@test.local',
            'governorate_name' => 'Cairo',
            'city' => 'Nasr City',
        ], $overrides));

        // حقول يُضبطها الـCheckout خادميًا (خارج $fillable عمدًا)
        $order->order_number = $orderNumber;
        $order->subtotal = 100.00;
        $order->shipping_cost = 40.00;
        $order->total = 140.00;
        $order->save();

        return $order;
    }

    protected function makeCoupon(string $code, array $overrides = []): Coupon
    {
        // used_count خارج $fillable عمدًا — يُضبط بإسناد مباشر
        $usedCount = $overrides['used_count'] ?? 0;
        unset($overrides['used_count']);

        $coupon = Coupon::create(array_merge([
            'code' => $code,
            'type' => 'percentage',
            'value' => 10.00,
            'is_active' => true,
        ], $overrides));

        $coupon->used_count = $usedCount;
        $coupon->save();

        return $coupon;
    }

    protected function makeReview(Product $product, User $user, int $rating, array $overrides = []): Review
    {
        // product_id/user_id/status خارج $fillable عمدًا — إسناد مباشر (القيد الفريد
        // reviews_user_product_unique يمنع تكرار تقييم لنفس المستخدم/المنتج)
        $status = $overrides['status'] ?? 'approved';
        unset($overrides['status']);

        $review = new Review(array_merge([
            'author_name' => $user->name,
            'rating' => $rating,
            'body' => 'Great product',
        ], $overrides));

        $review->product_id = $product->id;
        $review->user_id = $user->id;
        $review->status = $status;
        $review->save();

        return $review;
    }
}
