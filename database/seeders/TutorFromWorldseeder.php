<?php

namespace Database\Seeders;

use App\Enums\PageEnum;
use App\Enums\SectionEnum;
use App\Models\CMS;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TutorFromWorldseeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        CMS::insert([
            'page_name' => PageEnum::HOME,
            'section_name' => SectionEnum::HOME_TUTOR_FROM_WORLD,
            'title' => 'Tutors from all over the world offer online  lessons',
            'sub_title' => "Learn languages online with the world's best tutors",
        ]);
    }
}
