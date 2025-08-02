<?php

namespace App\Http\Controllers\Web\Backend\CMS;

use App\Enums\PageEnum;
use App\Enums\SectionEnum;
use App\Http\Controllers\Controller;
use App\Models\CMS;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class HowLessonWorkController extends Controller
{
    /**
     * Display a listing of the resource.
     */
     public function index(Request $request){

        // dd('ok');
        $data = CMS::where('section_name', SectionEnum::HOW_LESSON_WORK)->where('page_name',PageEnum::FIND_TUTORS)->first();

        // return $data;
        if ($request->ajax()) {

          $data = CMS::where('section_name', SectionEnum::HOW_LESSON_WORKS)->where('page_name',PageEnum::FIND_TUTORS)->latest()
            ->get();

            return DataTables::of($data)
                ->addIndexColumn()

                ->addColumn('description', function ($data) {
                    $page_content = $data->description;
                    $short_page_content = strlen($page_content) > 60 ? substr($page_content, 0, 60).'...' : $page_content;

                    return '<p>'.$short_page_content.'</p>';
                })
                ->addColumn('status', function ($data) {
                    $status = ' <div class="form-check form-switch">';
                    $status .= ' <input onclick="showStatusChangeAlert('.$data->id.')" type="checkbox" class="form-check-input" id="customSwitch'.$data->id.'" getAreaid="'.$data->id.'" name="status"';
                    if ($data->status == 'active') {
                        $status .= 'checked';
                    }
                    $status .= '><label for="customSwitch'.$data->id.'" class="form-check-label" for="customSwitch"></label></div>';

                    return $status;
                })
                ->addColumn('action', function ($data) {
                    return '<div class="text-center"><div class="btn-group btn-group-sm" role="group" aria-label="Basic example">
                                <a href="'.route('admin.cms.home.how_lesson_work.edit', ['how_lesson_work' => $data->id]).'" class="text-white btn btn-primary" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="#" onclick="showDeleteConfirm(' . $data->id . ')" type="button" class="text-white btn btn-danger" title="Delete">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </div>';
                })
                ->rawColumns(['description', 'action', 'status'])
                ->make(true);
        }

        return view('backend.layouts.cms.how_lesson_work.index', compact('data'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('backend.layouts.cms.how_lesson_work.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string',
            'description' => 'required|string',
        ]);

        // dd($request->all());



        CMS::create([
            'page_name' =>  PageEnum::FIND_TUTORS,
            'section_name' => SectionEnum::HOW_LESSON_WORKS,
            'title' => $request->title,
            'description' => $request->description,
        ]);

        return redirect()->route('admin.cms.home.how_lesson_work.index')->with('t-success', 'Home work created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {

    }

        public function updateHowLessonWork(Request $request){

        $request->validate([
            'title' => 'required|string',
            'description' => 'required|string',
        ]);

        // update or create

        CMS::updateOrCreate(
            [
                'page_name' => PageEnum::FIND_TUTORS,
                'section_name' => SectionEnum::HOW_LESSON_WORK,
            ],
            [
                'title' => $request->title,
                'description' => $request->description,
            ]
        );

        return back()->with('t-success', 'How Lesson work updated successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $data = CMS::find($id);

        return view('backend.layouts.cms.how_lesson_work.edit',compact('data'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'title' => 'required|string',
            'description' => 'required|string',
        ]);

        $data = CMS::find($id);


            $data->title = $request->title;
            $data->description = $request->description;

            $data->save();

        return redirect()->route('admin.cms.home.how_lesson_work.index')->with('t-success', 'Home work updated successfully.');

    }

    /**
     * Remove the specified resource from storage.
     */
     public function destroy(string $id)
    {
        $data = CMS::findOrFail($id);

        $data->delete();
        return response()->json([
                'success' => true,
                'message' => 'deleted Successfully.',
                'data' => $data,
            ]);
    }

    public function change_status(int $id)
    {
        $data = CMS::findOrFail($id);
        if ($data->status == 'inactive') {

            // return $data;
            $data->status = 'active';
            $data->save();

            return response()->json([
                'success' => true,
                'message' => 'Published Successfully.',
                'data' => $data,
            ]);
        } else {
            $data->status = 'inactive';
            $data->save();

            return response()->json([
                'success' => false,
                'message' => 'Unpublished Successfully.',
                'data' => $data,
            ]);
        }
}
}
