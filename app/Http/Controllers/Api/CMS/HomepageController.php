<?php

namespace App\Http\Controllers\Api\CMS;

use App\Enums\PageEnum;
use App\Enums\SectionEnum;
use App\Http\Controllers\Controller;
use App\Models\CMS;
use App\Models\Review;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class HomepageController extends Controller
{
    use ApiResponse;

    public function index(){
        $banner  = CMS::select('title','background_image','description')->where('page_name',PageEnum::HOME)->where('section_name',SectionEnum::BANNER)->first();

        $tutorFromWorld = CMS::select('title','sub_title')->where('page_name',PageEnum::HOME)->where('section_name',SectionEnum::HOME_TUTOR_FROM_WORLD)->first();

        $homeSubject = CMS::select('title','sub_title')->where('page_name',PageEnum::HOME)->where('section_name',SectionEnum::HOME_SUBJECT)->first();

        $homeHowWorks = CMS::select('title','description','image_url')->where('page_name',PageEnum::HOME)->where('section_name',SectionEnum::HOME_HOW_WORKS)->get();

        $homeWhy = CMS::select('title','description','image_url')->where('page_name',PageEnum::HOME)->where('section_name',SectionEnum::HOME_WHY)->get();

        $homeBecomeTeacher = CMS::select('title','sub_title','description','image_url')->where('page_name',PageEnum::HOME)->where('section_name',SectionEnum::HOME_BECOME_TEACHER)->first();

        $reviews = Review::with('studentProfile')->latest()->take(6)->get();

        $data = [
            'banner' => $banner,
            'tutorFromWorld' => $tutorFromWorld,
            'homeSubject' => $homeSubject,
            'homeHowWorks' => $homeHowWorks,
            'homeWhy' => $homeWhy,
            'homeBecomeTeacher' => $homeBecomeTeacher,
            'reviews' => $reviews
        ];
        return $this->success($data,'Home page cms contents',201);
    }
}
