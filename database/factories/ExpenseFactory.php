<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $categories = [
            'Bahan Bakar',
            'Listrik',
            'Gaji Karyawan',
            'Supplies Laundry',
            'Maintenance Mesin',
            'Transportasi',
            'Internet & Telepon',
            'Administrasi',
            'Promosi & Marketing',
            'Lain-lain'
        ];

        return [
            'outlet_id' => \App\Models\Outlet::factory(),
            'kategori' => fake()->randomElement($categories),
            'amount' => fake()->randomFloat(2, 10000, 500000),
            'description' => fake()->sentence(),
            'date' => fake()->dateTimeBetween('-30 days', 'today'),
        ];
    }
}
