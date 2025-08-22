<?php

namespace Database\Seeders;

use App\Enums\PageEnum;
use App\Enums\SectionEnum;
use App\Models\CMS;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BecomeTutorHowWorkSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        CMS::insert([
            [
                'page_name' => PageEnum::BECOME_TUTOR,
                'section_name' => SectionEnum::BECOME_TUTOR_HOW_WORKS,
                'title' => 'Teaching resources',
                'description' => '<p>Complete your tutor profile with your expertise, experience, teaching style, and set your hourly rate.</p><p>&nbsp;</p><ul><li>Upload profile photo</li><li>Add video introduction</li><li>Set your rates</li><li>List your specialties&nbsp;</li></ul>',
                'created_at' => now(),
            ],
            [
                'page_name' => PageEnum::BECOME_TUTOR,
                'section_name' => SectionEnum::BECOME_TUTOR_HOW_WORKS,
                'title' => 'Get Students',
                'description' => '<p>Our matching algorithm connects you with students who match your teaching style and expertise.</p><p>&nbsp;</p><ul><li>Smart matching</li><li>Global student base</li><li>Booking management</li><li>Calendar integration</li></ul>',
                'created_at' => now(),
            ],
            [
                'page_name' => PageEnum::BECOME_TUTOR,
                'section_name' => SectionEnum::BECOME_TUTOR_HOW_WORKS,
                'title' => 'Teach & Earn',
                'description' => '<p>Conduct lessons through our HD video platform and get paid securely for every completed lesson.</p><p>&nbsp;</p><ul><li>HD video classroom</li><li>Interactive tools</li><li>Secure payments</li><li>Teaching resources</li></ul>',
                'created_at' => now(),
            ],
        ]);
    }
}
