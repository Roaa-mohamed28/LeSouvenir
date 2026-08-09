<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\FaqResource;
use App\Services\FaqService;

class FaqController extends Controller
{
    public function __construct(private readonly FaqService $faqs)
    {
    }

    /** الأسئلة الشائعة الظاهرة فقط. */
    public function index()
    {
        return FaqResource::collection($this->faqs->listVisible());
    }
}
