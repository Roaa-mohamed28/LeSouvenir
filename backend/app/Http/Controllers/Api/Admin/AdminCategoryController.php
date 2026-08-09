<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminCategoryController extends Controller
{
    public function __construct(private readonly CategoryService $categories)
    {
    }

    public function index(): JsonResponse
    {
        return CategoryResource::collection($this->categories->listAdmin())->response();
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $this->authorize('create', Category::class);

        $category = $this->categories->create($request->validated());

        return (new CategoryResource($category))->response()->setStatusCode(201);
    }

    public function show(int $categoryId): JsonResponse
    {
        return (new CategoryResource($this->categories->find($categoryId)))->response();
    }

    public function update(UpdateCategoryRequest $request, int $categoryId): JsonResponse
    {
        $category = $this->categories->find($categoryId);
        $this->authorize('update', $category);

        return (new CategoryResource($this->categories->update($categoryId, $request->validated())))->response();
    }

    public function archive(int $categoryId): JsonResponse
    {
        $category = $this->categories->find($categoryId);
        $this->authorize('update', $category);

        return (new CategoryResource($this->categories->archive($categoryId)))->response();
    }

    public function restore(int $categoryId): JsonResponse
    {
        $category = $this->categories->find($categoryId);
        $this->authorize('update', $category);

        return (new CategoryResource($this->categories->restore($categoryId)))->response();
    }

    public function destroy(int $categoryId): JsonResponse
    {
        $category = $this->categories->find($categoryId);
        $this->authorize('delete', $category);

        $this->categories->delete($categoryId);

        return response()->json(['message' => 'Category deleted.']);
    }
}
