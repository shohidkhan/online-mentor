<?php

namespace Database\Seeders;

use App\Enums\PageEnum;
use App\Enums\SectionEnum;
use App\Models\CMS;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class HowLessonWorkSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        CMS::insert([
            [
                'page_name' => PageEnum::FIND_TUTORS,
                'section_name' => SectionEnum::HOW_LESSON_WORKS,
                'title' => 'Choose a tutor:',
                'description' => 'You can use filters in the "Find tutors" section to narrow the search results based on your needs and budget. You can choose based on the specialty needed, specify your price range, preferred time, etc. You can even filter tutors by nationality or other languages they speak. If you have any questions for a tutor, you can message them directly.'
            ],
            [
                'page_name' => PageEnum::FIND_TUTORS,
                'section_name' => SectionEnum::HOW_LESSON_WORKS,
                'title' => 'Book your first lesson:',
                'description' => "Once you've found a tutor, you can book your first lesson at a time and day that works best for you. During your first lesson, you'll discuss your needs and goals with your private English tutor."
            ],
            [
                'page_name' => PageEnum::FIND_TUTORS,
                'section_name' => SectionEnum::HOW_LESSON_WORKS,
                'title' => 'Buy a lesson package:',
                'description' => "Once you've found a tutor, you can book your first lesson at a time and day that works best for you. During your first lesson, you'll discuss your needs and goals with your private English tutor."
            ],
            [
                'page_name' => PageEnum::FIND_TUTORS,
                'section_name' => SectionEnum::HOW_LESSON_WORKS,
                'title' => 'During and after your lessons:',
                'description' => "Once you've found a tutor, you can book your first lesson at a time and day that works best for you. During your first lesson, you'll discuss your needs and goals with your private English tutor."
            ],
            [
                'page_name' => PageEnum::FIND_TUTORS,
                'section_name' => SectionEnum::HOW_LESSON_WORKS,
                'title' => 'Confirming your lessons and leaving a review:',
                'description' => "Once you've found a tutor, you can book your first lesson at a time and day that works best for you. During your first lesson, you'll discuss your needs and goals with your private English tutor."
            ],
            [
                'page_name' => PageEnum::FIND_TUTORS,
                'section_name' => SectionEnum::HOW_LESSON_WORK,
                'title' => 'How do online English lessons with Syntax Master work?',
                'description' => "Booking and following a lesson with an online English tutor at Syntax Master is easy:"
            ],
        ]);
    }
}
