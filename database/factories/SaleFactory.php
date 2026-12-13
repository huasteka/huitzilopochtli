<?php

namespace Database\Factories;

use App\Sale;
use Illuminate\Database\Eloquent\Factories\Factory;

class SaleFactory extends Factory
{
    protected $model = Sale::class;

    public function definition()
    {
        return [
            Sale::CODE => $this->faker->md5(),
            Sale::DESCRIPTION => $this->faker->paragraph(5),
            Sale::GROSS_VALUE => sprintf('%.2f', $this->faker->randomFloat(2)),
            Sale::NET_VALUE => sprintf('%.2f', $this->faker->randomFloat(2)),
            Sale::DISCOUNT => sprintf('%.2f', $this->faker->randomFloat(2)),
        ];
    }
}
