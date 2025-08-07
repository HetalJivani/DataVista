<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Shift;

class ShiftSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $shifts = [
            [
                'shift_name' => 'Morning Shift',
                'start_time' => '06:00:00',
                'end_time' => '14:00:00',
                'duration_hours' => 8.0,
                'is_active' => true,
                'description' => 'First shift of the day, 6 AM to 2 PM'
            ],
            [
                'shift_name' => 'Evening Shift',
                'start_time' => '14:00:00',
                'end_time' => '22:00:00',
                'duration_hours' => 8.0,
                'is_active' => true,
                'description' => 'Second shift of the day, 2 PM to 10 PM'
            ],
            [
                'shift_name' => 'Night Shift',
                'start_time' => '22:00:00',
                'end_time' => '06:00:00',
                'duration_hours' => 8.0,
                'is_active' => true,
                'description' => 'Third shift of the day, 10 PM to 6 AM'
            ]
        ];
        
        foreach ($shifts as $shift) {
            Shift::create($shift);
        }
    }
}
