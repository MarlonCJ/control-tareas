<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSystemSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $hexRule = ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'];

        return [
            'app_name' => ['required', 'string', 'max:100'],
            'app_tagline' => ['nullable', 'string', 'max:160'],
            'primary_color' => $hexRule,
            'accent_color' => $hexRule,
            'sidebar_bg_color' => $hexRule,
            'sidebar_text_color' => $hexRule,
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'remove_logo' => ['sometimes', 'boolean'],
        ];
    }
}
