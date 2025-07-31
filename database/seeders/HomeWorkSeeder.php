<?php

namespace Database\Seeders;

use App\Enums\PageEnum;
use App\Enums\SectionEnum;
use App\Models\CMS;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class HomeWorkSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        CMS::insert([
            [
                'page_name' => PageEnum::HOME,
                'section_name' => SectionEnum::HOME_HOW_WORKS,
                'title' => 'Discover Your Ideal Tutor',
                'description' => "Browse hundreds of expert tutors across different subjects. Whether you're learning a new language or exploring a creative skill, we'll match you with the perfect instructor to help you succeed.",
                'image_url' => '/frontend/hw1.jpg',
            ],
            [
                'page_name' => PageEnum::HOME,
                'section_name' => SectionEnum::HOME_HOW_WORKS,
                'title' => 'Flexible Scheduling Made Easy',
                'description' => "Pick the time that works for you. With full control over your schedule, you can book lessons anytime—day or night—and reschedule with ease.",
                'image_url' => '/frontend/hw2.jpg',
            ],
            [
                'page_name' => PageEnum::HOME,
                'section_name' => SectionEnum::HOME_HOW_WORKS,
                'title' => 'Step Into Our Interactive Classroom',
                'description' => "Experience live classes in a feature-rich virtual space. Share documents, use collaborative tools, and learn face-to-face with your tutor, all in one seamless platform.",
                'image_url' => '/frontend/hw3.jpg',
            ],
        ]);
    }
}
