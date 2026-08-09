<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateReviewRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;

/**
 * ReviewController (عميل) — إنشاء تقييم.
 * user_id من auth فقط؛ author_name Snapshot من اسم المستخدم (لا من الطلب)؛
 * status = pending خادميًا (اعتدال قبل الظهور).
 */
class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews)
    {
    }

    public function store(CreateReviewRequest $request): JsonResponse
    {
        $this->authorize('create', Review::class);

        $review = $this->reviews->create(
            userId: $request->user()->id,
            productId: (int) $request->validated('product_id'),
            authorName: $request->user()->name,
            rating: (int) $request->validated('rating'),
            body: $request->validated('body'),
        );

        return (new ReviewResource($review))->response()->setStatusCode(201);
    }
}
