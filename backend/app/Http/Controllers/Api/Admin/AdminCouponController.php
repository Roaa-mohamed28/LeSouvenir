<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCouponRequest;
use App\Http\Requests\Admin\UpdateCouponRequest;
use App\Http\Resources\CouponResource;
use App\Models\Coupon;
use App\Services\CouponService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminCouponController extends Controller
{
    public function __construct(private readonly CouponService $coupons)
    {
    }

    public function index(Request $request): JsonResponse
    {
        return CouponResource::collection(
            $this->coupons->paginate($request->input('search'), (int) $request->input('per_page', 20))
        )->response();
    }

    public function store(StoreCouponRequest $request): JsonResponse
    {
        $this->authorize('create', Coupon::class);

        $coupon = $this->coupons->create(
            $request->safe()->except(['product_ids', 'collection_ids']),
            $request->validated('product_ids') ?? [],
            $request->validated('collection_ids') ?? [],
        );

        return (new CouponResource($coupon))->response()->setStatusCode(201);
    }

    public function show(int $couponId): JsonResponse
    {
        return (new CouponResource($this->coupons->find($couponId)))->response();
    }

    public function update(UpdateCouponRequest $request, int $couponId): JsonResponse
    {
        $coupon = $this->coupons->find($couponId);
        $this->authorize('update', $coupon);

        $updated = $this->coupons->update(
            $couponId,
            $request->safe()->except(['product_ids', 'collection_ids']),
            array_key_exists('product_ids', $request->validated()) ? $request->validated('product_ids') ?? [] : null,
            array_key_exists('collection_ids', $request->validated()) ? $request->validated('collection_ids') ?? [] : null,
        );

        return (new CouponResource($updated))->response();
    }

    public function setActive(Request $request, int $couponId): JsonResponse
    {
        $coupon = $this->coupons->find($couponId);
        $this->authorize('update', $coupon);

        $data = $request->validate(['is_active' => ['required', 'boolean']]);

        return (new CouponResource($this->coupons->setActive($couponId, (bool) $data['is_active'])))->response();
    }

    public function destroy(int $couponId): JsonResponse
    {
        $coupon = $this->coupons->find($couponId);
        $this->authorize('delete', $coupon);

        $this->coupons->delete($couponId);

        return response()->json(['message' => 'Coupon deleted.']);
    }
}
