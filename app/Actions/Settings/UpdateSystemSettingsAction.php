<?php

declare(strict_types=1);

namespace App\Actions\Settings;

use App\Models\SystemSetting;
use App\Services\SystemSettingsService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

readonly class UpdateSystemSettingsAction
{
    public function __construct(
        private SystemSettingsService $settingsService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?UploadedFile $logo = null, bool $removeLogo = false): SystemSetting
    {
        $settings = $this->settingsService->currentRecord();
        $logoPath = $settings->logo_path;

        if ($removeLogo && $logoPath !== null) {
            Storage::disk('public')->delete($logoPath);
            $logoPath = null;
        }

        if ($logo !== null) {
            if ($logoPath !== null) {
                Storage::disk('public')->delete($logoPath);
            }
            $logoPath = $logo->store('branding', 'public');
        }

        $settings->update([
            'app_name' => (string) $data['app_name'],
            'app_tagline' => isset($data['app_tagline']) && $data['app_tagline'] !== '' ? (string) $data['app_tagline'] : null,
            'primary_color' => (string) $data['primary_color'],
            'accent_color' => (string) $data['accent_color'],
            'sidebar_bg_color' => (string) $data['sidebar_bg_color'],
            'sidebar_text_color' => (string) $data['sidebar_text_color'],
            'logo_path' => $logoPath,
        ]);

        $this->settingsService->clearCache();

        return $settings->refresh();
    }

    public function resetColors(): SystemSetting
    {
        $settings = $this->settingsService->currentRecord();
        $defaults = $this->settingsService->defaultAttributes();

        $settings->update([
            'primary_color' => $defaults['primary_color'],
            'accent_color' => $defaults['accent_color'],
            'sidebar_bg_color' => $defaults['sidebar_bg_color'],
            'sidebar_text_color' => $defaults['sidebar_text_color'],
        ]);

        $this->settingsService->clearCache();

        return $settings->refresh();
    }
}
