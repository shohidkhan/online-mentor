<?php

namespace App\Http\Controllers\Web\Backend\CMS;

use App\Enums\PageEnum;
use App\Enums\SectionEnum;
use App\Http\Controllers\Controller;
use App\Models\CMS;
use Illuminate\Http\Request;

class TutorEarnMoneyController extends Controller
{
    public function index(Request $request){

        $data = CMS::where('section_name', SectionEnum::TUTOR_EARN_MONEY)->where('page_name',PageEnum::BECOME_TUTOR)->first();

        return view('backend.layouts.cms.tutor_earn_money.index', compact('data'));
    }



    public function update(Request $request)
    {
        $request->validate([
            'title' => 'required|string',
            'description' => 'required|string',
            'image_url' => 'required|mimes:png,jpg',
        ]);

        $data = CMS::where('section_name', SectionEnum::TUTOR_EARN_MONEY)->where('page_name',PageEnum::BECOME_TUTOR)->first();
        // dd($data);
        $imageName = null;
        if ($request->hasFile('image_url')) {
                if ($data && $data->image_url) {
                    $previousImagePath = public_path($data->image_url);
                    if (file_exists($previousImagePath)) {
                        unlink($previousImagePath);
                    }
                }

                $imageName = uploadImage($request->file('image_url'), 'become_tutor');
            }else {
                $imageName = $data->image_url;
            }
        CMS::updateOrCreate(
['page_name' => PageEnum::BECOME_TUTOR, 'section_name' => SectionEnum::TUTOR_EARN_MONEY],
        [
                'title' => $request->title,
                'description' => $request->description,
                'image_url' => $imageName
            ]
        );

        return redirect()->route('admin.cms.home.tutor_earn_money.index')->with('t-success', 'Home Tutor From World updated successfully.');

    }
}
