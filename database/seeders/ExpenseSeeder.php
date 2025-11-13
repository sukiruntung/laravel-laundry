<?php

namespace Database\Seeders;

use App\Models\Expense;
use App\Models\Outlet;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ExpenseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get existing outlets or create one for testing
        $outlets = Outlet::all();

        if ($outlets->isEmpty()) {
            echo "No outlets found. Please seed outlets first.\n";
            return;
        }

        // Create expenses for each outlet
        $outlets->each(function ($outlet) {
            Expense::factory()
                ->count(rand(10, 25))
                ->create(['outlet_id' => $outlet->id]);
        });

        echo "Created expenses for {$outlets->count()} outlets.\n";
    }
}
