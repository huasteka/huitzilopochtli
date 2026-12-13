<?php

namespace Database\Factories;

use App\Contact;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContactFactory extends Factory
{
    protected $model = Contact::class;

    public function definition()
    {
        return [
            Contact::PHONE => $this->faker->phoneNumber(),
            Contact::ADDRESS => $this->faker->streetAddress(),
            Contact::ADDRESS_COMPLEMENT => $this->faker->address(),
            Contact::POSTAL_CODE => $this->faker->postcode(),
            Contact::CITY => $this->faker->city(),
            Contact::REGION => $this->faker->city(),
            Contact::COUNTRY => $this->faker->country(),
        ];
    }
}
