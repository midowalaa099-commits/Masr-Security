<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'version' => ['required', 'string', 'size:64'],
            'name_en' => ['required', 'string', 'max:255'], 'name_ar' => ['required', 'string', 'max:255'],
            'sector' => ['required', Rule::in(['general', 'healthcare', 'education', 'sports'])],
            'sort_order' => ['required', 'integer', 'min:0', 'max:100000'],
            'active' => ['sometimes', 'boolean'], 'homepage' => ['sometimes', 'boolean'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:3072'],
            'source_url' => ['nullable', 'url:https', 'max:2048'],
        ];
    }
}
