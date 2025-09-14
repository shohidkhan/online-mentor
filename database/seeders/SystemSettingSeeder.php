<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        SystemSetting::insert([
            [
                'id'             => 1,
                'title'          => 'VARONA ACADEMY',
                'email'          => 'info@varonaacademy.com',
                'system_name'    => 'VARONA ACADEMY',
                'copyright_text' => 'VARONA ACADEMY © 2025',
                'logo'           => 'frontend/varona_academy_logo.png',
                'favicon'        => 'frontend/varona_academy_logo.png',
                'description'    => 'Varona Academy',
                'created_at'     => Carbon::now(),
            ],
        ]);
    }
}
