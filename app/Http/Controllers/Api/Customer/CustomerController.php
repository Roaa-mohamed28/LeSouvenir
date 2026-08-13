<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\CustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * CustomerController — ملف العميل (عرض/تحديث).
 * Ownership: updateProfile(userId من auth) — لا يمكن تعديل بيانات غيرك.
 */
class CustomerController extends Controller
{
    public function __construct(private readonly CustomerService $customers)
    {
    }

    public function show(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $this->authorize('update', $request->user());

        $user = $this->customers->updateProfile(
            $request->user()->id,
            $request->safe()->only(['name', 'phone', 'email']),
        );

        return (new UserResource($user))->response();
    }
}
