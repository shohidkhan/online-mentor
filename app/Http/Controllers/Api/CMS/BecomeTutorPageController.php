<?php

namespace App\Http\Controllers\Api\CMS;

use App\Enums\PageEnum;
use App\Enums\SectionEnum;
use App\Http\Controllers\Controller;
use App\Models\CMS;
use App\Models\Faq;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class BecomeTutorPageController extends Controller
{
    use ApiResponse;

    public function index(){
         $banner = CMS::select('title','description','background_image')->where('page_name', PageEnum::BECOME_TUTOR)->where('section_name', SectionEnum::BANNER)->first();

         $howWorks = CMS::select('title','description')->where('page_name',PageEnum::BECOME_TUTOR)->where('section_name',SectionEnum::BECOME_TUTOR_HOW_WORKS)->get();

         $whyTeachWithSyntaxTitle =  CMS::select('title','sub_title','image_url')->where('page_name',PageEnum::BECOME_TUTOR)->where('section_name',SectionEnum::TEACH_WITH_SYNTAX_MASTER)->first();

         $whyTeachWithSyntaxMasters = CMS::select('title','description','image_url')->where('page_name',PageEnum::BECOME_TUTOR)->where('section_name',SectionEnum::TEACH_WITH_SYNTAX_MASTERS)->get();

         $faqs = Faq::all();

         $tutorEarnMoney = CMS::select('title','description','image_url')->where('page_name',PageEnum::BECOME_TUTOR)->where('section_name',SectionEnum::TUTOR_EARN_MONEY)->first();

         $data = [
             'banner' => $banner,
             'howWorks' => $howWorks,
             'whyTeachWithSyntaxMaster' =>[
                 'whyTeachWithSyntaxTitle' => $whyTeachWithSyntaxTitle,
                 'whyTeachWithSyntaxMasters' => $whyTeachWithSyntaxMasters,
             ],
             'faqs' => $faqs,
             'tutorEarnMoney' => $tutorEarnMoney
         ];

         return $this->success($data,'Become tutor page cms contents',201);
    }
}
