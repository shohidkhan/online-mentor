<?php

namespace Database\Seeders;

use App\Enums\PageEnum;
use App\Enums\SectionEnum;
use App\Models\CMS;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class HomeBecomeTeacherSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        CMS::insert(
            [
                'page_name' => PageEnum::HOME,
                'section_name' => SectionEnum::HOME_BECOME_TEACHER,
                'title' => 'Become a teacher today.',
                'sub_title' => 'For teachers',
                'description' => "<p>Experience a safe, effective, and affordable learning journey. We're here for language learners like you.</p><ul><li>Set your own hourly rates and cash out your earnings anytime.</li><li>Teach from home or any other convenient location of your choice.</li><li>Teach international students from every corner of the world.</li></ul>",
                'image_url' => '/frontend/become_t.jpg',
            ]
            );
    }
}
