<?php

namespace App\Services;

use App\Exceptions\Domain\DomainException;
use App\Models\Faq;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * FaqService — الأسئلة الشائعة (CRUD + إعادة ترقيم + نقل).
 *
 * Business Rules (مطابقة لـ renumberFaqs/moveFaq في الكود):
 * - الترتيب يُعاد ترقيمه 1..N بعد كل عملية إضافة/تحديث/حذف/نقل —
 *   لا فجوات ولا تعادلات في display_order أبدًا.
 * - النقل: تبديل display_order مع الجار (up/down) ثم إعادة ترقيم.
 * - الأيقونات مقيدة بـ ENUM الـDB (flame/sparkles/help).
 * - كل عملية متعددة الصفوف داخل معاملة واحدة (اتساق الترتيب).
 */
class FaqService
{
    private const VALID_ICONS = ['flame', 'sparkles', 'help'];

    public function __construct(
        private readonly AuditLogService $audit,
    ) {
    }

    public function listVisible(): Collection
    {
        return Faq::where('is_visible', true)
            ->orderBy('display_order')
            ->get();
    }

    public function listAdmin(): Collection
    {
        return Faq::orderBy('display_order')->get();
    }

    public function create(array $data): Faq
    {
        return DB::transaction(function () use ($data) {
            $clean = $this->sanitize($data);

            if (! isset($clean['display_order'])) {
                $max = Faq::max('display_order') ?? 0;
                $clean['display_order'] = (int) $max + 1;
            }

            $faq = Faq::create($clean);

            $this->renumber();

            $this->audit->record('faq.created', 'faq', $faq->id, null, ['title_en' => $faq->title_en], null, 'admin');

            return $faq->fresh();
        });
    }

    public function update(int $id, array $data): Faq
    {
        return DB::transaction(function () use ($id, $data) {
            $faq = $this->find($id);

            $faq->fill($this->sanitize($data));
            $faq->save();

            $this->renumber();

            $this->audit->record('faq.updated', 'faq', $faq->id, null, ['title_en' => $faq->title_en], null, 'admin');

            return $faq->fresh();
        });
    }

    public function delete(int $id): void
    {
        DB::transaction(function () use ($id) {
            $faq = $this->find($id);

            $this->audit->record('faq.deleted', 'faq', $faq->id, ['title_en' => $faq->title_en], null, null, 'admin');

            $faq->delete();
            $this->renumber();
        });
    }

    /** نقل سؤال لأعلى/أسفل بترتيب واحد (مطابق moveFaq). تعيد true إذا نُقل. */
    public function move(int $id, string $direction): bool
    {
        if (! in_array($direction, ['up', 'down'], true)) {
            throw new DomainException('Direction must be up or down.');
        }

        return DB::transaction(function () use ($id, $direction) {
            $sorted = Faq::orderBy('display_order')->orderBy('id')->get();
            $index = $sorted->search(fn (Faq $f) => $f->id === $id);

            if ($index === false) {
                throw (new ModelNotFoundException())->setModel(Faq::class, $id);
            }

            $target = $direction === 'up' ? $index - 1 : $index + 1;
            if ($target < 0 || $target >= $sorted->count()) {
                return false; // في الحافة — لا حركة (مطابق الكود)
            }

            $item = $sorted[$index];
            $neighbor = $sorted[$target];

            $itemOrder = $item->display_order;
            $neighborOrder = $neighbor->display_order;

            $item->forceFill(['display_order' => $neighborOrder])->save();
            $neighbor->forceFill(['display_order' => $itemOrder])->save();

            $this->renumber();
            $this->audit->record('faq.moved', 'faq', $id, null, ['direction' => $direction], null, 'admin');

            return true;
        });
    }

    public function find(int $id): Faq
    {
        $faq = Faq::find($id);
        if (! $faq) {
            throw (new ModelNotFoundException())->setModel(Faq::class, $id);
        }

        return $faq;
    }

    /** إعادة الترقيم 1..N بالترتيب الحالي (display_order ثم id لاستقرار الترتيب). */
    private function renumber(): void
    {
        $i = 1;
        foreach (Faq::orderBy('display_order')->orderBy('id')->get() as $faq) {
            if ((int) $faq->display_order !== $i) {
                $faq->forceFill(['display_order' => $i])->save();
            }
            $i++;
        }
    }

    private function sanitize(array $data): array
    {
        $allowed = ['title_en', 'title_ar', 'steps_en', 'steps_ar', 'icon', 'display_order', 'is_visible'];

        $clean = [];
        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $clean[$field] = $data[$field];
            }
        }

        if (isset($clean['icon']) && $clean['icon'] !== null && ! in_array($clean['icon'], self::VALID_ICONS, true)) {
            throw new DomainException('FAQ icon must be one of: flame, sparkles, help.');
        }

        return $clean;
    }
}
