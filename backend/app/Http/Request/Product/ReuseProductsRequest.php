<?php

declare(strict_types=1);

namespace HiEvents\Http\Request\Product;

use HiEvents\Http\Request\BaseRequest;
use HiEvents\Validators\Rules\RulesHelper;

class ReuseProductsRequest extends BaseRequest
{
    public function rules(): array
    {
        return [
            'products' => ['required', 'array', 'max:50'],
            'products.*.product_id' => ['required', 'integer', 'distinct'],
            'products.*.prices' => ['required', 'array'],
            'products.*.prices.*.id' => ['required', 'integer'],
            'products.*.prices.*.price' => [...RulesHelper::MONEY, 'required'],
            // Null : sans limite. Present, pour qu'un oubli ne vende pas sans limite.
            'products.*.prices.*.quantity' => ['present', 'nullable', 'integer', 'min:0'],
        ];
    }
}
