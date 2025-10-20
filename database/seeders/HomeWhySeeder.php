<?php

namespace Database\Seeders;

use App\Enums\PageEnum;
use App\Enums\SectionEnum;
use App\Models\CMS;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class HomeWhySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        CMS::insert([
            [
                'page_name' => PageEnum::HOME,
                'section_name' => SectionEnum::HOME_WHY,
                'title' => 'Verified tutors',
                'description' => "Our community has over 2,000 expert tutors – all with prior teaching experience.",
                'image_url' => '/frontend/r1.jpg',
            ],
            [
                'page_name' => PageEnum::HOME,
                'section_name' => SectionEnum::HOME_WHY,
                'title' => 'Affordable',
                'description' => "With lesson prices starting at $5, Varona academy provides remote language learning to fit any budget.",
                'image_url' => '/frontend/r2.jpg',
            ],
            [
                'page_name' => PageEnum::HOME,
                'section_name' => SectionEnum::HOME_WHY,
                'title' => 'Flexible schedule',
                'description' => "We make learning happen on your schedule. Book lessons when you want to learn.",
                'image_url' => '/frontend/r3.jpg',
            ],
            [
                'page_name' => PageEnum::HOME,
                'section_name' => SectionEnum::HOME_WHY,
                'title' => 'Travel Assistance',
                'description' => "Prepare for that big trip the right way. Know the language and customs. Do's and don't.",
                'image_url' => '/frontend/r4.jpg',
            ],
        ]);
    }
}