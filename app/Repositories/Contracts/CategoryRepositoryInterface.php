<?php

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use App\Models\Category;

/**
 * CategoryRepositoryInterface — وصول للبيانات فقط.
 */
interface CategoryRepositoryInterface
{
    public function find(int $id): ?Category;

    public function findBySlug(string $slug): ?Category;

    /** فئات المتجر النشطة (is_archived = false) بترتيب العرض — التنقل/المتجر. */
    public function listActiveOrdered(): Collection;

    /** كل الفئات للأدمن (AdminCategories) بترتيب العرض. */
    public function listAdmin(): Collection;

    public function count(): int;
}
