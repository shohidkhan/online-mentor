<?php

namespace Database\Seeders;

use App\Enums\PageEnum;
use App\Enums\SectionEnum;
use App\Models\CMS;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class BannerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        CMS::insert([
            [
                'page_name' => PageEnum::HOME,
                'section_name' => SectionEnum::BANNER,
                'title' => 'Learn Any Skill With Expert Tutors',
                'description' => 'Connect with professional tutors in languages, arts, photography, music and more. Start your learning journey today.',
                'background_image' => '/frontend/Video _6.mp4',
            ],
            [
                'page_name' => PageEnum::FIND_TUTORS,
                'section_name' => SectionEnum::BANNER,
                'title' => 'Find Your Perfect Tutor',
                'description' => 'Connect with professional tutors in languages, arts, photography, music and more. Start your learning journey today.',
                'background_image' => '/frontend/Video _5.mp4',
            ],
            [
                'page_name' => PageEnum::BECOME_TUTOR,
                'section_name' => SectionEnum::BANNER,
                'title' => 'Teach Online,Earn More',
                'description' => 'Connect with professional tutors in languages, arts, photography, music and more. Start your learning journey today.',
                'background_image' => '/frontend/Video _2.mp4',
            ],
        ]);
    }
}
