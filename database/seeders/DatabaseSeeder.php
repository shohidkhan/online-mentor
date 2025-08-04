<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(UsersTableSeeder::class);
        $this->call(SocialMediaSeeder::class);
        $this->call(SystemSettingSeeder::class);
        $this->call(DynamicPageSeeder::class);
        $this->call(FaqSeeder::class);
        $this->call(DaysTableSeeder::class);
        $this->call(SlotsTableSeeder::class);
        $this->call(SubjectsTableSeeder::class);
        $this->call(BannerSeeder::class);
        $this->call(HomeWorkSeeder::class);
        $this->call(HomeWhySeeder::class);
        $this->call(BecomeTutorHowWorkSeeder::class);
        $this->call(HowLessonWorkSeeder::class);
        $this->call(HomeBecomeTeacherSeeder::class);
        $this->call(TutorFromWorldseeder::class);
        $this->call(HomeSubjectSeeder::class);
        $this->call(TutorEarnMoneySeeder::class);
        $this->call(WhyTeachWithSyntaxSeeder::class);
        $this->call(TeacherSeeder::class);
    }
}
