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
            // only one address can be the default, so a test has to ask for it
            DeliveryAddress::IS_DEFAULT => false,
        ];
    }
}
