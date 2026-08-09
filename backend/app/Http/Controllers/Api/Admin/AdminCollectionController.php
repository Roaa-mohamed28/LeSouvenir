<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCollectionRequest;
use App\Http\Requests\Admin\UpdateCollectionRequest;
use App\Http\Resources\CollectionResource;
use App\Models\Collection;
use App\Services\CollectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminCollectionController extends Controller
{
    public function __construct(private readonly CollectionService $collections)
    {
    }

    public function index(): JsonResponse
    {
        return CollectionResource::collection($this->collections->listAdmin())->response();
    }

    public function store(StoreCollectionRequest $request): JsonResponse
    {
        $this->authorize('create', Collection::class);

        $collection = $this->collections->create(
            $request->safe()->except(['product_ids']),
            $request->validated('product_ids') ?? [],
        );

        return (new CollectionResource($collection))->response()->setStatusCode(201);
    }

    public function show(int $collectionId): JsonResponse
    {
        $collection = $this->collections->find($collectionId);
        $collection->load('products');

        return (new CollectionResource($collection))->response();
    }

    public function update(UpdateCollectionRequest $request, int $collectionId): JsonResponse
    {
        $collection = $this->collections->find($collectionId);
        $this->authorize('update', $collection);

        $updated = $this->collections->update(
            $collectionId,
            $request->safe()->except(['product_ids']),
            array_key_exists('product_ids', $request->validated()) ? $request->validated('product_ids') ?? [] : null,
        );

        return (new CollectionResource($updated))->response();
    }

    public function toggleVisibility(int $collectionId, ?bool $visible = null): JsonResponse
    {
        $collection = $this->collections->find($collectionId);
        $this->authorize('update', $collection);

        $updated = $this->collections->toggleVisibility($collectionId, ! $collection->is_visible);

        return (new CollectionResource($updated))->response();
    }

    public function destroy(int $collectionId): JsonResponse
    {
        $collection = $this->collections->find($collectionId);
        $this->authorize('delete', $collection);

        $this->collections->delete($collectionId);

        return response()->json(['message' => 'Collection deleted.']);
    }
}
