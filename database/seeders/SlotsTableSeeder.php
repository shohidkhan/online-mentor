<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SlotsTableSeeder extends Seeder
{
    public function run()
    {
        $slots = [];
        $start = strtotime('00:00');
        $end = strtotime('23:30');

        while ($start < strtotime('24:00')) {
            $slots[] = [
                'time' => date('H:i:s', $start),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $start = strtotime('+30 minutes', $start);
        }

        DB::table('slots')->insert($slots);
    }
}
