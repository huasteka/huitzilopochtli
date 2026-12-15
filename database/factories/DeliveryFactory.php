<?php

namespace Database\Factories;

use App\Delivery;
use Illuminate\Database\Eloquent\Factories\Factory;

class DeliveryFactory extends Factory
{
    protected $model = Delivery::class;

    public function definition()
    {
        $deliveryTime = $this->faker->numberBetween(1, 30);
        $sentAt = $this->faker->dateTime();
        $arrivedAt = (clone $sentAt)->add(new \DateInterval("P{$deliveryTime}D"));

        return [
            Delivery::SENT_AT => $sentAt->format('Y-m-d H:m:i'),
            Delivery::ARRIVED_AT => $arrivedAt->format('Y-m-d H:m:i'),
            Delivery::DELIVERY_TIME => $deliveryTime,
        ];
    }
}
