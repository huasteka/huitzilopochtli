<?php

namespace Database\Factories;

use App\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition()
    {
        return [
            Product::NAME => $this->faker->name(),
            Product::CODE => $this->faker->md5(),
            Product::DESCRIPTION => $this->faker->paragraph(10),
        ];
    }
}
