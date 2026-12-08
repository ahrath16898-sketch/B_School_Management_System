<?php

namespace App\Http\Controllers\Api;

use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Setting::with('updatedBy')->orderBy('key');
        $this->applySearch($query, $request, ['key', 'value']);

        return $this->success($this->paginate($query, $request));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'key' => ['required', 'string', 'max:255'],
            'value' => ['nullable', 'string'],
        ]);

        $setting = Setting::updateOrCreate(
            ['key' => $validated['key']],
            [
                'value' => $validated['value'] ?? null,
                'updated_by_user' => $request->user()?->id,
            ]
        );

        return $this->created($setting->load('updatedBy'), 'Setting saved');
    }

    public function show(Setting $setting): JsonResponse
    {
        return $this->success($setting->load('updatedBy'));
    }

    public function update(Request $request, Setting $setting): JsonResponse
    {
        $validated = $request->validate([
            'key' => ['sometimes', 'string', 'max:255', Rule::unique('settings', 'key')->ignore($setting->id)],
            'value' => ['nullable', 'string'],
        ]);

        $setting->update([
            ...$validated,
            'updated_by_user' => $request->user()?->id,
        ]);

        return $this->success($setting->load('updatedBy'), 'Setting updated');
    }

    public function destroy(Setting $setting): JsonResponse
    {
        $setting->delete();

        return $this->success(null, 'Setting deleted');
    }
}
