<?php

namespace App\Http\Requests;

use App\Enums\ProductType;
use App\Services\Catalog\ProductCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Query parameters for GET /api/products, e.g.
 *   ?q=eldn+rign&platform=steam,xbox&region=europe&type=game&price_min=1000&price_max=5000
 *   &in_stock=1&sort=price_asc&page=2&per_page=24
 * Invalid values -> 422 with a message per field (Laravel does this automatically).
 */
class ProductIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // public endpoint
    }

    /** Turn "steam,xbox" into ['steam', 'xbox'] before validating. */
    protected function prepareForValidation(): void
    {
        foreach (['platform', 'region', 'type', 'slugs'] as $key) {
            if (is_string($this->input($key))) {
                $this->merge([$key => array_values(array_filter(array_map('trim', explode(',', $this->input($key)))))]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'q' => ['sometimes', 'nullable', 'string', 'max:100'],   // search term (typo-tolerant)
            // Specific products by slug (the wishlist page): one request instead of one per product.
            'slugs' => ['sometimes', 'array', 'max:50'],
            'slugs.*' => ['string', 'max:200'],
            'platform' => ['sometimes', 'array'],
            'platform.*' => ['string', 'exists:platforms,slug'],
            'region' => ['sometimes', 'array'],
            'region.*' => ['string', 'exists:regions,code'],
            'type' => ['sometimes', 'array'],
            'type.*' => [Rule::enum(ProductType::class)],
            'price_min' => ['sometimes', 'integer', 'min:0'],
            'price_max' => ['sometimes', 'integer', 'min:0'],
            'in_stock' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', Rule::in(ProductCatalog::SORTS)],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'between:1,48'],
        ];
    }
}
