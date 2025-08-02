<?php

namespace Database\Seeders;

use App\Enums\PageEnum;
use App\Enums\SectionEnum;
use App\Models\CMS;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TutorEarnMoneySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        CMS::insert([
            [
                'page_name' => PageEnum::BECOME_TUTOR,
                'section_name' => SectionEnum::TUTOR_EARN_MONEY,
                'title' => 'Earn money by teaching online',
                'description' => 'You can teach thousands of learners from the comfort of your living room by connecting with thousands of learners around the world.',
                'image_url' => '/frontend/tutor_earn_m.jpg',
            ]
        ]);
    }
}
