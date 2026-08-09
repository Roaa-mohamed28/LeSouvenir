<?php

namespace Tests\Feature\Services;

use App\Exceptions\Domain\DomainException;
use App\Models\Setting;
use App\Services\StoreSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreSettingsServiceTest extends TestCase
{
    use RefreshDatabase;

    private StoreSettingsService $settings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->settings = app(StoreSettingsService::class);
    }

    public function test_all_returns_defaults_when_empty(): void
    {
        $all = $this->settings->all();

        $this->assertArrayHasKey('contact', $all);
        $this->assertArrayHasKey('payment', $all);
        $this->assertArrayHasKey('homepage', $all);
        $this->assertArrayHasKey('policies', $all);
        $this->assertArrayHasKey('delivery', $all);
        $this->assertSame(65, $all['delivery']['defaultShippingCost']);
        $this->assertSame(500, $all['delivery']['freeShippingAbove']);
    }

    public function test_get_merges_existing_with_defaults(): void
    {
        // إعداد قديم بدون مفتاح جديد — الدمج يكمل من الافتراضي
        Setting::updateOrInsert(
            ['key' => 'contact'],
            ['value' => json_encode(['phone' => '01111111111']), 'updated_at' => now()]
        );

        $contact = $this->settings->get('contact');

        $this->assertSame('01111111111', $contact['phone']); // قيمة محفوظة
        $this->assertSame('lesouvenir', $contact['instagram']); // افتراضي مكتمل
    }

    public function test_update_deep_merges_and_audits(): void
    {
        $updated = $this->settings->update(['delivery' => ['defaultShippingCost' => 70]]);

        $this->assertSame(70, $updated['delivery']['defaultShippingCost']);
        $this->assertSame(500, $updated['delivery']['freeShippingAbove']); // غير مذكور → محفوظ

        $row = Setting::find('delivery');
        $this->assertSame(70, $row->value['defaultShippingCost']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'settings.updated', 'entity_type' => 'settings']);
    }

    public function test_unknown_key_is_rejected(): void
    {
        $this->expectException(DomainException::class);
        $this->settings->update(['evil_key' => ['x' => 1]]);
    }

    public function test_active_governorates_ordered(): void
    {
        \App\Models\Governorate::create(['name_en' => 'Cairo', 'name_ar' => 'القاهرة', 'shipping_cost' => 40, 'is_active' => true, 'sort_order' => 2]);
        \App\Models\Governorate::create(['name_en' => 'Giza', 'name_ar' => 'الجيزة', 'shipping_cost' => 45, 'is_active' => true, 'sort_order' => 1]);
        \App\Models\Governorate::create(['name_en' => 'Aswan', 'name_ar' => 'أسوان', 'shipping_cost' => 80, 'is_active' => false, 'sort_order' => 3]);

        $governorates = $this->settings->activeGovernorates();

        $this->assertSame(2, $governorates->count());
        $this->assertSame('Giza', $governorates->first()->name_en); // مرتّبة بالـsort_order
    }
}
