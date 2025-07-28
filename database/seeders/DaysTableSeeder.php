<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DaysTableSeeder extends Seeder
{
    public function run()
    {
        $days = [
            'Sunday',
            'Monday',
            'Tuesday',
            'Wednesday',
            'Thursday',
            'Friday',
            'Saturday',
        ];

        foreach ($days as $day) {
            DB::table('days')->insert([
                'name' => $day,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
