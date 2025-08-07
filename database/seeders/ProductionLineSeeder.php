<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\ProductionLine;

class ProductionLineSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $productionLines = [
            [
                'name' => 'Production Line 1',
                'code' => 'PL001',
                'capacity_per_day' => 1850,
                'description' => 'Non-woven fabric production line with capacity of 1850 units per day',
                'status' => 'active',
                'efficiency_rate' => 95.5
            ],
            [
                'name' => 'Production Line 2', 
                'code' => 'PL002',
                'capacity_per_day' => 3200,
                'description' => 'High-capacity non-woven fabric production line with capacity of 3200 units per day',
                'status' => 'active',
                'efficiency_rate' => 92.8
            ],
            [
                'name' => 'Production Line 3',
                'code' => 'PL003', 
                'capacity_per_day' => 4200,
                'description' => 'Premium non-woven fabric production line with capacity of 4200 units per day',
                'status' => 'active',
                'efficiency_rate' => 98.2
            ]
        ];
        
        foreach ($productionLines as $line) {
            ProductionLine::create($line);
        }
    }
}
