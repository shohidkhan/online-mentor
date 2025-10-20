<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SubjectsTableSeeder extends Seeder
{
    public function run()
    {
        $subjects = [
            [
                'name' => 'Foreign Languages',
                'image' => 'backend/subjects/Languages.png',
            ],
            [
                'name' => 'Music',
                'image' => 'backend/subjects/Music.png',
            ],
            [
                'name' => 'Math',
                'image' => 'backend/subjects/Math.png',
            ],
            [
                'name' => 'Art',
                'image' => 'backend/subjects/Art.png',
            ],
            [
                'name' => 'Yoga',
                'image' => 'backend/subjects/Yoga.png',
            ],
            [
                'name' => 'Computer Programming',
                'image' => 'backend/subjects/ComputerProgramming.png',
            ],
            [
                'name' => 'Writing Composition',
                'image' => 'backend/subjects/WrittingComposition.png',
            ],
            [
                'name' => 'Chess',
                'image' => 'backend/subjects/Chess.png',
            ],
        ];

        foreach ($subjects as $subject) {
            DB::table('subjects')->insert([
                'name'       => $subject['name'],
                'image'      => $subject['image'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}