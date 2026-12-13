<?php

namespace Database\Factories;

use App\Purchase;
use Illuminate\Database\Eloquent\Factories\Factory;

class PurchaseFactory extends Factory
{
    protected $model = Purchase::class;

    public function definition()
    {
        return [
            Purchase::CODE => $this->faker->md5(),
            Purchase::DESCRIPTION => $this->faker->paragraph(5),
            Purchase::GROSS_VALUE => sprintf('%.2f', $this->faker->randomFloat(2)),
            Purchase::NET_VALUE => sprintf('%.2f', $this->faker->randomFloat(2)),
            Purchase::DISCOUNT => sprintf('%.2f', $this->faker->randomFloat(2)),
        ];
    }
}
