<?php

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use App\Models\Collection;

/**
 * CollectionRepositoryInterface — وصول للبيانات فقط.
 */
interface CollectionRepositoryInterface
{
    public function find(int $id): ?Collection;

    public function findBySlug(string $slug): ?Collection;

    /** مجموعات المتجر الظاهرة (is_visible) مع منتجاتها — الرئيسية/صفحات المجموعات. */
    public function listVisibleWithProducts(): EloquentCollection;

    /** كل المجموعات للأدمن (AdminCollections) بترتيب العرض. */
    public function listAdmin(): EloquentCollection;

    public function count(): int;
}
