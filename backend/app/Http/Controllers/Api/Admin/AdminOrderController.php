<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Http\Requests\Admin\VerifyPaymentRequest;
use App\Http\Resources\OrderResource;
use App\Models\Payment;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * AdminOrderController — إدارة الطلبات (أدمن فقط).
 * - تغيير حالة الطلب/الدفع: انتقالات مُتحقق منها في OrderService.
 * - الفاتورة من الـSnapshots المخزنة (لا إعادة حساب).
 * - بث إثبات الدفع: الوصول للملف من Storage خاص بصلاحية أدمن فقط.
 */
class AdminOrderController extends Controller
{
    public function __construct(private readonly OrderService $orders)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'string', 'in:pending,preparing,shipped,delivered,cancelled'],
        ]);

        return OrderResource::collection(
            $this->orders->paginateAdmin($filters, (int) $request->input('per_page', 20))
        )->response();
    }

    public function show(int $orderId): JsonResponse
    {
        $order = $this->orders->getInvoice($orderId);

        return (new OrderResource($order))->response();
    }

    /** تغيير حالة الطلب (انتقالات مُتحقق منها — 409 عند المخالفة). */
    public function updateStatus(UpdateOrderStatusRequest $request, int $orderId): JsonResponse
    {
        $order = $this->orders->find($orderId);
        $this->authorize('update', $order);

        $updated = $this->orders->changeStatus(
            $orderId,
            $request->validated('status'),
            $request->user()->id,
            'admin',
            ['ip_address' => $request->ip(), 'user_agent' => $request->userAgent()],
        );

        return (new OrderResource($updated->load('items')))->response();
    }

    /** التحقق من إثبات دفع / تغيير حالة دفع (أدمن). */
    public function updatePaymentStatus(VerifyPaymentRequest $request, int $paymentId): JsonResponse
    {
        $payment = Payment::findOrFail($paymentId);
        $this->authorize('update', $payment->order);

        $updated = $this->orders->changePaymentStatus(
            $paymentId,
            $request->validated('status', 'verified'),
            $request->user()->id,
            'admin',
            ['ip_address' => $request->ip(), 'user_agent' => $request->userAgent()],
        );

        return response()->json([
            'payment' => [
                'id' => $updated->id,
                'status' => $updated->status,
                'verified_by' => $updated->verified_by,
                'verified_at' => $updated->verified_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * بث ملف إثبات الدفع من Storage خاص — أدمن فقط.
     * (الملف ليس في public — لا يمكن الوصول له بدون هذه الصلاحية.)
     */
    public function paymentProof(int $paymentId): StreamedResponse|JsonResponse
    {
        $payment = Payment::findOrFail($paymentId);
        $this->authorize('update', $payment->order);

        if (! $payment->proof_path || ! Storage::disk('local')->exists($payment->proof_path)) {
            return response()->json(['message' => 'No proof file found.'], 404);
        }

        return Storage::disk('local')->response($payment->proof_path);
    }
}
