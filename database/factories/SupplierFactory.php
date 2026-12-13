<?php

namespace Database\Factories;

use App\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

class SupplierFactory extends Factory
{
    protected $model = Supplier::class;

    public function definition()
    {
        return [
            Supplier::NAME => $this->faker->name(),
            Supplier::TRADE_NAME => $this->faker->company(),
            Supplier::LEGAL_DOCUMENT_CODE => $this->faker->md5(),
        ];
    }
}
