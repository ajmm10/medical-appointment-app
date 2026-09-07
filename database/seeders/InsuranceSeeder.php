<?php

namespace Database\Seeders;

use App\Models\Insurance;
use Illuminate\Database\Seeder;

class InsuranceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $insurances = [
            [
                'name' => 'GNP Seguros',
                'code' => 'GNP-CONV',
                'discount_rate' => 20.00,
                'description' => 'Convenio general de GNP con cobertura del 20% en consultas y tratamientos selectos.',
                'status' => true,
            ],
            [
                'name' => 'Axa Seguros',
                'code' => 'AXA-CONV',
                'discount_rate' => 15.00,
                'description' => 'Convenio preferencial con Axa para consultas de medicina general y especialidades.',
                'status' => true,
            ],
            [
                'name' => 'MetLife',
                'code' => 'MET-CONV',
                'discount_rate' => 10.00,
                'description' => 'Descuento del 10% en todas las citas agendadas a través del convenio MetLife.',
                'status' => true,
            ],
            [
                'name' => 'Seguros Banorte',
                'code' => 'BAN-CONV',
                'discount_rate' => 25.00,
                'description' => 'Cobertura especial del 25% para citas y valoraciones médicas iniciales.',
                'status' => false,
            ],
        ];

        foreach ($insurances as $insurance) {
            Insurance::create($insurance);
        }
    }
}
