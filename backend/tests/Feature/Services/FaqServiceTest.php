<?php

namespace Tests\Feature\Services;

use App\Exceptions\Domain\DomainException;
use App\Services\FaqService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaqServiceTest extends TestCase
{
    use RefreshDatabase;

    private FaqService $faqs;

    protected function setUp(): void
    {
        parent::setUp();
        $this->faqs = app(FaqService::class);
    }

    private function faqData(string $title, array $overrides = []): array
    {
        return array_merge([
            'title_en' => $title,
            'title_ar' => $title,
            'steps_en' => ['Step 1'],
            'steps_ar' => ['خطوة ١'],
            'icon' => 'flame',
        ], $overrides);
    }

    public function test_create_assigns_next_display_order(): void
    {
        $a = $this->faqs->create($this->faqData('How to Use'));
        $b = $this->faqs->create($this->faqData('Delivery'));

        $this->assertSame(1, $a->display_order);
        $this->assertSame(2, $b->display_order);
        $this->assertDatabaseHas('audit_logs', ['action' => 'faq.created']);
    }

    public function test_delete_renumbers_sequentially(): void
    {
        $a = $this->faqs->create($this->faqData('One'));
        $b = $this->faqs->create($this->faqData('Two'));
        $c = $this->faqs->create($this->faqData('Three'));

        $this->faqs->delete($b->id);

        $remaining = $this->faqs->listAdmin();
        $this->assertSame(2, $remaining->count());
        $this->assertSame([1, 2], $remaining->pluck('display_order')->all());
        $this->assertSame($a->id, $remaining[0]->id);
        $this->assertSame($c->id, $remaining[1]->id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'faq.deleted']);
    }

    public function test_move_up_and_down(): void
    {
        $a = $this->faqs->create($this->faqData('A'));
        $b = $this->faqs->create($this->faqData('B'));
        $c = $this->faqs->create($this->faqData('C'));

        // تحريك C لأعلى → A, C, B
        $this->assertTrue($this->faqs->move($c->id, 'up'));
        $order = $this->faqs->listAdmin()->pluck('id')->all();
        $this->assertSame([$a->id, $c->id, $b->id], $order);
        $this->assertSame([1, 2, 3], $this->faqs->listAdmin()->pluck('display_order')->all());

        // تحريك A لأسفل → C, A, B
        $this->assertTrue($this->faqs->move($a->id, 'down'));
        $order = $this->faqs->listAdmin()->pluck('id')->all();
        $this->assertSame([$c->id, $a->id, $b->id], $order);
        $this->assertDatabaseHas('audit_logs', ['action' => 'faq.moved']);
    }

    public function test_move_at_edge_is_noop(): void
    {
        $a = $this->faqs->create($this->faqData('A'));

        $this->assertFalse($this->faqs->move($a->id, 'up'));
        $this->assertFalse($this->faqs->move($a->id, 'down'));
        $this->assertSame(1, $a->fresh()->display_order);
    }

    public function test_invalid_icon_is_rejected(): void
    {
        $this->expectException(DomainException::class);
        $this->faqs->create($this->faqData('Bad Icon', ['icon' => 'star']));
    }

    public function test_list_visible_excludes_hidden(): void
    {
        $this->faqs->create($this->faqData('Visible 1'));
        $hidden = $this->faqs->create($this->faqData('Hidden', ['is_visible' => false]));

        $this->assertSame(1, $this->faqs->listVisible()->count());
        $this->assertSame(2, $this->faqs->listAdmin()->count());
        $this->assertFalse($hidden->is_visible);
    }
}
