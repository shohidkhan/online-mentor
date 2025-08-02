<?php

namespace App\Http\Controllers\Web\Backend\CMS;

use App\Enums\PageEnum;
use App\Enums\SectionEnum;
use App\Http\Controllers\Controller;
use App\Models\CMS;
use Illuminate\Http\Request;

class HomeSubjectController extends Controller
{
    public function index(Request $request){

        $data = CMS::where('section_name', SectionEnum::HOME_SUBJECT)->where('page_name',PageEnum::HOME)->first();

        return view('backend.layouts.cms.home_subject.index', compact('data'));
    }



    public function update(Request $request)
    {
        $request->validate([
            'title' => 'required|string',
            'sub_title' => 'required|string',
        ]);

        CMS::updateOrCreate(
['page_name' => PageEnum::HOME, 'section_name' => SectionEnum::HOME_SUBJECT],
        [
                'title' => $request->title,
                'sub_title' => $request->sub_title,
            ]
        );

        return redirect()->route('admin.cms.home.home_subject.index')->with('t-success', 'Home Tutor From World updated successfully.');

    }
}
