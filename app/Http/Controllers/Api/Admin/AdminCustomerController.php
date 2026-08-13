<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Http\Resources\UserResource;
use App\Services\CustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminCustomerController extends Controller
{
    public function __construct(private readonly CustomerService $customers)
    {
    }

    public function index(Request $request): JsonResponse
    {
        return UserResource::collection(
            $this->customers->paginate($request->input('search'), (int) $request->input('per_page', 20))
        )->response();
    }

    public function show(int $customerId): JsonResponse
    {
        $customer = $this->customers->find($customerId);

        abort_unless($customer, 404, 'Customer not found.');

        return (new UserResource($customer))->response();
    }

    public function orders(Request $request, int $customerId): JsonResponse
    {
        // تأكد أن المعرّف فعليًا لعميل (لا أدمن) — قائمة العملاء تستبعد الأدمن
        $customer = $this->customers->find($customerId);
        abort_unless($customer && ! $customer->isAdmin(), 404, 'Customer not found.');

        return OrderResource::collection(
            $this->customers->orders($customerId, (int) $request->input('per_page', 20))
        )->response();
    }
}
