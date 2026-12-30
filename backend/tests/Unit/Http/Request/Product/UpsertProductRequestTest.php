<?php

namespace Tests\Unit\Http\Request\Product;

use HiEvents\Http\Request\Product\UpsertProductRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class UpsertProductRequestTest extends TestCase
{
    public function test_a_product_read_from_the_api_can_be_sent_back_with_its_quantity_sold(): void
    {
        $validator = Validator::make([
            'title' => '2 nuits + spa',
            'type' => 'PAID',
            'product_type' => 'TICKET',
            'product_category_id' => 1,
            'quantity_sold' => 4,
            'waitlist_enabled' => true,
            'prices' => [['id' => 1, 'price' => 140.00, 'initial_quantity_available' => 4, 'quantity_sold' => 4]],
        ], (new UpsertProductRequest())->rules());

        $this->assertTrue($validator->passes(), $validator->errors()->toJson());
    }
}
