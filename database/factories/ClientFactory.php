<?php

namespace Database\Factories;

use App\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClientFactory extends Factory
{
    protected $model = Client::class;

    public function definition()
    {
        return [
            Client::NAME => $this->faker->name(),
            Client::LEGAL_DOCUMENT_CODE => $this->faker->md5(),
        ];
    }
}
