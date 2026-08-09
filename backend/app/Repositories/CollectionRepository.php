<?php

namespace App\Repositories;

use App\Models\Collection;
use App\Repositories\Contracts\CollectionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * CollectionRepository — Data Access فقط.
 */
class CollectionRepository implements CollectionRepositoryInterface
{
    public function find(int $id): ?Collection
    {
        return Collection::find($id);
    }

    public function findBySlug(string $slug): ?Collection
    {
        return Collection::where('slug', $slug)->first();
    }

    public function listVisibleWithProducts(): EloquentCollection
    {
        return Collection::where('is_visible', true)
            ->with('products')
            ->orderBy('display_order')
            ->get();
    }

    public function listAdmin(): EloquentCollection
    {
        return Collection::orderBy('display_order')->get();
    }

    public function count(): int
    {
        return Collection::count();
    }
}
