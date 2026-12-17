<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

readonly class SystemSettingsService
{
    private const string CACHE_KEY = 'control_tareas.system_settings.v2';

    public function current(): SystemSetting
    {
        if (! Schema::hasTable('system_settings')) {
            return $this->defaultsModel();
        }

        /** @var array<string, mixed> $attributes */
        $attributes = Cache::remember(self::CACHE_KEY, 3600, function (): array {
            $record = SystemSetting::query()->first()
                ?? SystemSetting::query()->create($this->defaultAttributes());

            return $record->only([
                'id',
                'app_name',
                'app_tagline',
                'primary_color',
                'accent_color',
                'sidebar_bg_color',
                'sidebar_text_color',
                'logo_path',
            ]);
        });

        $setting = new SystemSetting;
        $setting->forceFill($attributes);
        $setting->exists = isset($attributes['id']);

        return $setting;
    }

    public function currentRecord(): SystemSetting
    {
        return SystemSetting::query()->first()
            ?? SystemSetting::query()->create($this->defaultAttributes());
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array<string, string|null>
     */
    public function defaultAttributes(): array
    {
        return [
            'app_name' => (string) config('app.name', 'Control Tareas'),
            'app_tagline' => 'Gestión de tareas, estudio y equipos',
            'primary_color' => '#0f172a',
            'accent_color' => '#4f46e5',
            'sidebar_bg_color' => '#0f172a',
            'sidebar_text_color' => '#e2e8f0',
            'logo_path' => null,
        ];
    }

    private function defaultsModel(): SystemSetting
    {
        return new SystemSetting($this->defaultAttributes());
    }
}
