<?php

namespace App\Repositories;

use App\Models\Category;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * CategoryRepository — Data Access فقط.
 */
class CategoryRepository implements CategoryRepositoryInterface
{
    public function find(int $id): ?Category
    {
        return Category::find($id);
    }

    public function findBySlug(string $slug): ?Category
    {
        return Category::where('slug', $slug)->first();
    }

    public function listActiveOrdered(): Collection
    {
        return Category::where('is_archived', false)
            ->orderBy('display_order')
            ->get();
    }

    public function listAdmin(): Collection
    {
        return Category::orderBy('display_order')->get();
    }

    public function count(): int
    {
        return Category::count();
    }
}
