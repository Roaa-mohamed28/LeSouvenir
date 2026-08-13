<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MoveFaqRequest;
use App\Http\Requests\Admin\StoreFaqRequest;
use App\Http\Requests\Admin\UpdateFaqRequest;
use App\Http\Resources\FaqResource;
use App\Models\Faq;
use App\Services\FaqService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminFaqController extends Controller
{
    public function __construct(private readonly FaqService $faqs)
    {
    }

    public function index(): JsonResponse
    {
        return FaqResource::collection($this->faqs->listAdmin())->response();
    }

    public function store(StoreFaqRequest $request): JsonResponse
    {
        $this->authorize('create', Faq::class);

        $faq = $this->faqs->create($request->validated());

        return (new FaqResource($faq))->response()->setStatusCode(201);
    }

    public function show(int $faqId): JsonResponse
    {
        return (new FaqResource($this->faqs->find($faqId)))->response();
    }

    public function update(UpdateFaqRequest $request, int $faqId): JsonResponse
    {
        $faq = $this->faqs->find($faqId);
        $this->authorize('update', $faq);

        return (new FaqResource($this->faqs->update($faqId, $request->validated())))->response();
    }

    /** نقل سؤال لأعلى/لأسفل (إعادة ترقيم تلقائية). */
    public function move(MoveFaqRequest $request, int $faqId): JsonResponse
    {
        $faq = $this->faqs->find($faqId);
        $this->authorize('update', $faq);

        $moved = $this->faqs->move($faqId, $request->validated('direction'));

        return response()->json(['moved' => $moved, 'faqs' => FaqResource::collection($this->faqs->listAdmin())]);
    }

    public function destroy(int $faqId): JsonResponse
    {
        $faq = $this->faqs->find($faqId);
        $this->authorize('delete', $faq);

        $this->faqs->delete($faqId);

        return response()->json(['message' => 'FAQ deleted.']);
    }
}
