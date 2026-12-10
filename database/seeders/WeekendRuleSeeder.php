<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\WeekendRule;
use Illuminate\Database\Seeder;

class WeekendRuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        $days = [
            0 => ['day_name' => 'Sunday',    'is_weekend' => true],
            1 => ['day_name' => 'Monday',    'is_weekend' => false],
            2 => ['day_name' => 'Tuesday',   'is_weekend' => false],
            3 => ['day_name' => 'Wednesday', 'is_weekend' => false],
            4 => ['day_name' => 'Thursday',  'is_weekend' => false],
            5 => ['day_name' => 'Friday',    'is_weekend' => false],
            6 => ['day_name' => 'Saturday',  'is_weekend' => false],
        ];

        foreach($days as $dayOfWeek => $data) {
            WeekendRule::updateOrCreate([
                'day_of_week'   => $dayOfWeek
            ], $data);
        }
    }
}
