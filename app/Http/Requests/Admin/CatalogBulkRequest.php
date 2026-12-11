<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CatalogBulkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $products = $this->input('entity') === 'products';

        return [
            'entity' => ['required', Rule::in(['products', 'categories'])],
            'action' => ['required', Rule::in($products ? ['active', 'inactive', 'draft', 'delete', 'category', 'brand', 'pricing'] : ['active', 'inactive', 'delete'])],
            'selection' => ['required', Rule::in(['selected', 'all_matching'])],
            'ids' => ['required_if:selection,selected', 'array', 'max:10000'],
            'ids.*' => ['integer', 'distinct', Rule::exists($products ? 'products' : 'categories', 'id')],
            'filters' => ['sometimes', 'array:search,status,category,brand,pricing'],
            'filters.search' => ['nullable', 'string', 'max:255'],
            'filters.status' => ['nullable', Rule::in($products ? ['active', 'inactive', 'draft'] : ['active', 'inactive'])],
            'filters.category' => ['nullable', 'integer', 'exists:categories,id'],
            'filters.brand' => ['nullable', 'string', 'max:255'],
            'filters.pricing' => ['nullable', Rule::in(['priced', 'unpriced'])],
            'value' => match ($this->input('action')) {
                'category' => ['required', 'integer', 'exists:categories,id'],
                'brand' => ['required', 'string', 'exists:product_brands,name'],
                default => ['nullable'],
            },
        ];
    }
}
