<?php

namespace Database\Factories;

use App\Merchandise;
use Illuminate\Database\Eloquent\Factories\Factory;

class MerchandiseFactory extends Factory
{
    protected $model = Merchandise::class;

    public function definition()
    {
        return [
            Merchandise::RETAIL_PRICE => sprintf('%.2f', $this->faker->randomFloat(2)),
            Merchandise::PURCHASE_PRICE => sprintf('%.2f', $this->faker->randomFloat(2)),
        ];
    }
}
