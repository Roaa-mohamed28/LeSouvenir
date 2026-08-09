<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Http\Resources\SettingsResource;
use App\Models\Setting;
use App\Services\StoreSettingsService;
use Illuminate\Http\JsonResponse;

class AdminSettingsController extends Controller
{
    public function __construct(private readonly StoreSettingsService $settings)
    {
    }

    public function show(): SettingsResource
    {
        $this->authorize('viewAny', Setting::class);

        return new SettingsResource($this->settings->all());
    }

    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        $this->authorize('update', Setting::class);

        $updated = $this->settings->update($request->validated(), $request->user()->id);

        return (new SettingsResource($updated))->response();
    }
}
