<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * ReviewController — عام (Public): كل التقييمات المعتمدة فقط.
 * يُستخدم في قسم "What customers say" بالصفحة الرئيسية — لا تكشف حالة التقييم
 * ولا بيانات حساسة (ReviewResource يخفي status لغير الأدمن).
 */
class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews)
    {
    }

    public function index(Request $request): JsonResponse
    {
        return ReviewResource::collection(
            $this->reviews->paginateApproved((int) $request->input('per_page', 10))
        )->response();
    }
}
