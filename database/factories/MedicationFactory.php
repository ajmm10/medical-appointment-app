<?php

namespace Database\Factories;

use App\Models\Consultation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Medication>
 */
class MedicationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'consultation_id' => Consultation::factory(),
            'name' => $this->faker->randomElement(['Amoxicilina 500mg', 'Ibuprofeno 400mg', 'Paracetamol 500mg', 'Loratadina 10mg']),
            'dosage' => $this->faker->randomElement(['1 cada 8 horas', '1 cada 12 horas', '1 cada 24 horas']),
            'frequency' => $this->faker->randomElement(['Por 7 días', 'Por 5 días', 'Por 10 días']),
        ];
    }
}
