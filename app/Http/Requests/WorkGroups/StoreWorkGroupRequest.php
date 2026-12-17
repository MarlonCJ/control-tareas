<?php

declare(strict_types=1);

namespace App\Http\Requests\WorkGroups;

use App\Enums\WorkGroupRole;
use App\Models\WorkGroup;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', WorkGroup::class) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
            'members' => ['nullable', 'array'],
            'members.*' => ['integer', Rule::exists('users', 'id')->where('is_active', true)],
            'member_roles' => ['nullable', 'array'],
            'member_roles.*' => ['string', Rule::in(WorkGroupRole::values())],
        ];
    }
}
