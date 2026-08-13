<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\GovernorateResource;
use App\Http\Resources\SettingsResource;
use App\Services\StoreSettingsService;

/**
 * StoreController — بيانات المتجر العامة (Public):
 * الإعدادات الظاهرة + المحافظات النشطة (تُقرأ في الـCheckout).
 */
class StoreController extends Controller
{
    public function __construct(private readonly StoreSettingsService $settings)
    {
    }

    /** إعدادات المتجر (مدموجة مع الافتراضيات). */
    public function settings(): SettingsResource
    {
        return new SettingsResource($this->settings->all());
    }

    /** المحافظات النشطة وتكلفة الشحن. */
    public function governorates()
    {
        return GovernorateResource::collection($this->settings->activeGovernorates());
    }
}
