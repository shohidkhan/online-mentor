<?php

namespace Database\Seeders;

use App\Enums\PageEnum;
use App\Enums\SectionEnum;
use App\Models\CMS;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class HomeSubjectSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
         CMS::insert([
            'page_name' => PageEnum::HOME,
            'section_name' => SectionEnum::HOME_SUBJECT,
            'title' => 'Take a test, learn a new subject, or develop new skills',
            'sub_title' => "Learn or improve in over 10 different subjects: Languages, Art & Drawing, Artist Lessons, Photography.",
        ]);
    }
}
