<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Services\CategoryService;

class CategoryController extends Controller
{
    public function __construct(private readonly CategoryService $categories)
    {
    }

    /** فئات المتجر النشطة فقط (is_archived = false) بترتيب العرض. */
    public function index()
    {
        return CategoryResource::collection($this->categories->listActiveOrdered());
    }
}
