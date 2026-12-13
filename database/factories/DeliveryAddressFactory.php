<?php

namespace Database\Factories;

use App\DeliveryAddress;
use Illuminate\Database\Eloquent\Factories\Factory;

class DeliveryAddressFactory extends Factory
{
    protected $model = DeliveryAddress::class;

    public function definition()
    {
        return [
            DeliveryAddress::IS_DEFAULT => $this->faker->boolean(),
        ];
    }
}
