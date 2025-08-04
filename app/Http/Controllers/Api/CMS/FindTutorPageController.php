<?php

namespace App\Http\Controllers\Api\CMS;

use App\Enums\PageEnum;
use App\Enums\SectionEnum;
use App\Http\Controllers\Controller;
use App\Models\CMS;
use App\Models\Review;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class FindTutorPageController extends Controller
{
    use ApiResponse;

    public function index(){
        $findTutorPage = CMS::select('title','description','background_image')->where('page_name', PageEnum::FIND_TUTORS)->where('section_name', SectionEnum::BANNER)->first();

        $homeWhy = CMS::select('title','description','image_url')->where('page_name',PageEnum::HOME)->where('section_name',SectionEnum::HOME_WHY)->get();

        $howLessonWorks = CMS::select('title','description')->where('page_name',PageEnum::FIND_TUTORS)->where('section_name',SectionEnum::HOW_LESSON_WORKS)->get();

        $howLessonWorkTitle =  CMS::select('title','description')->where('page_name',PageEnum::FIND_TUTORS)->where('section_name',SectionEnum::HOW_LESSON_WORK)->first();


        $reviews = Review::latest()->take(6)->get();

        $data =  [
            'banner' => $findTutorPage,
            'homeWhy' => $homeWhy,
            'howLessonWorks' => [
                'howLessonWorkTitle' => $howLessonWorkTitle,
                'howLessonWorks' => $howLessonWorks,
            ],
            'reviews' => $reviews
        ];
        return $this->success($data,'Find tutor page cms contents',201);
    }
}
