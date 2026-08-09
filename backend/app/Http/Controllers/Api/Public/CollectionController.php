<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\CollectionResource;
use App\Services\CollectionService;

class CollectionController extends Controller
{
    public function __construct(private readonly CollectionService $collections)
    {
    }

    /** مجموعات المتجر الظاهرة مع منتجاتها. */
    public function index()
    {
        return CollectionResource::collection($this->collections->listVisibleWithProducts());
    }
}
