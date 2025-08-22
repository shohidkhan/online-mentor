<?php

namespace Database\Seeders;

use App\Enums\PageEnum;
use App\Enums\SectionEnum;
use App\Models\CMS;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class WhyTeachWithSyntaxSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        CMS::insert([
            [
                'page_name' => PageEnum::BECOME_TUTOR,
                'section_name' => SectionEnum::TEACH_WITH_SYNTAX_MASTER,
                'title' => 'Why Teach with Syntax Master',
                'sub_title' => 'Join thousands of tutors who have transformed their passion into a thriving career',
                'image_url' => '/frontend/why_teach.jpg',
                'description' => null
            ],
            [
                'page_name' => PageEnum::BECOME_TUTOR,
                'section_name' => SectionEnum::TEACH_WITH_SYNTAX_MASTERS,
                'title' => 'Excellent Earnings',
                'sub_title' => null,
                'description' => "<p>Earn $15-80 per hour based on your expertise and experience</p><p>&nbsp;</p><ul><li>Set your own rates</li><li>Weekly payments</li><li>No hidden fees</li><li>Bonus incentives&nbsp;</li></ul>",
                'image_url' => '/frontend/why_t1.png',
            ],
            [
                'page_name' => PageEnum::BECOME_TUTOR,
                'section_name' => SectionEnum::TEACH_WITH_SYNTAX_MASTERS,
                'title' => 'Complete Flexibility',
                'sub_title' => null,
                'description' => "<p>Earn $15-80 per hour based on your expertise and experience</p><p>&nbsp;</p><ul><li>Set your own rates</li><li>Weekly payments</li><li>No hidden fees</li><li>Bonus incentives&nbsp;</li></ul>",
                'image_url' => '/frontend/why_t2.png',
            ],
            [
                'page_name' => PageEnum::BECOME_TUTOR,
                'section_name' => SectionEnum::TEACH_WITH_SYNTAX_MASTERS,
                'title' => 'Professional Support',
                'sub_title' => null,
                'description' => "<p>Earn $15-80 per hour based on your expertise and experience</p><p>&nbsp;</p><ul><li>Set your own rates</li><li>Weekly payments</li><li>No hidden fees</li><li>Bonus incentives&nbsp;</li></ul>",
                'image_url' => '/frontend/why_t3.png',
            ],
            [
                'page_name' => PageEnum::BECOME_TUTOR,
                'section_name' => SectionEnum::TEACH_WITH_SYNTAX_MASTERS,
                'title' => 'Career Growth',
                'sub_title' => null,
                'description' => "<p>Earn $15-80 per hour based on your expertise and experience</p><p>&nbsp;</p><ul><li>Set your own rates</li><li>Weekly payments</li><li>No hidden fees</li><li>Bonus incentives&nbsp;</li></ul>",
                'image_url' => '/frontend/why_t4.png',
            ],
        ]);
    }
}
