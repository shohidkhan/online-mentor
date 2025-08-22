<?php

namespace App\Http\Controllers\Web\Backend\CMS;

use App\Enums\PageEnum;
use App\Enums\SectionEnum;
use App\Http\Controllers\Controller;
use App\Models\CMS;
use Illuminate\Http\Request;

class HomeBecomeTeacherController extends Controller
{
    /**
     * Display a listing of the resource.
     */
     public function index(Request $request){

        // dd('ok');
    $data = CMS::where('section_name', SectionEnum::HOME_BECOME_TEACHER)->where('page_name',PageEnum::HOME)->first();

        // return $data;


        return view('backend.layouts.cms.become_teacher.index', compact('data'));
    }







    public function update(Request $request)
    {
        $request->validate([
            'title' => 'required|string',
            'sub_title' => 'required|string',
            'image_url' => 'nullable|mimes:png,jpg',
            'description' => 'required|string',
        ]);

        $data =  CMS::where('section_name', SectionEnum::HOME_BECOME_TEACHER)->where('page_name',PageEnum::HOME)->first();

        $imageName = null;
        if ($request->hasFile('image_url')) {


                if ($data && $data->image_url) {
                    $previousImagePath = public_path($data->image_url);
                    if (file_exists($previousImagePath)) {
                        unlink($previousImagePath);
                    }
                }

                $imageName = uploadImage($request->file('image_url'), 'home');
            }else {
                $imageName = $data->image_url;
            }

            CMS::updateOrCreate(
                ['page_name' => PageEnum::HOME, 'section_name' => SectionEnum::HOME_BECOME_TEACHER],
                [
                    'title' => $request->title,
                    'sub_title' => $request->sub_title,
                    'image_url' => $imageName,
                    'description' => $request->description
                ]
            );

        return redirect()->route('admin.cms.home.become_teacher.index')->with('t-success', 'Home become teacher updated successfully.');

    }




}
