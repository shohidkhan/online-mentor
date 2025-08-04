<?php

namespace App\Http\Controllers\Web\Backend\CMS;

use App\Enums\PageEnum;
use App\Enums\SectionEnum;
use App\Http\Controllers\Controller;
use App\Models\CMS;
use Illuminate\Http\Request;
use Yajra\DataTables\DataTables;

class TeachWithSyntaxController extends Controller
{
   /**
     * Display a listing of the resource.
     */
     public function index(Request $request){

        // dd('ok');
        $data = CMS::where('section_name', SectionEnum::TEACH_WITH_SYNTAX_MASTER)->where('page_name',PageEnum::BECOME_TUTOR)->first();

        // return $data;
        if ($request->ajax()) {

          $data = CMS::where('section_name', SectionEnum::TEACH_WITH_SYNTAX_MASTERS)->where('page_name',PageEnum::BECOME_TUTOR)->latest()
            ->get();

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('image_url', function ($data) {
                      if ($data->image_url) {
                        $url = asset($data->image_url);
                        return '<img width="40" height="40" src="' . $url . '" />
                                ';
                    } else {
                        return '<span>No icon Available</span>';
                    }
                })
                ->addColumn('description', function ($data) {
                    $page_content = $data->description;
                    $short_page_content = strlen($page_content) > 40 ? substr($page_content, 0, 40).'...' : $page_content;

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
                                <a href="'.route('admin.cms.home.teach_with_syntax.edit', ['teach_with_syntax' => $data->id]).'" class="text-white btn btn-primary" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="#" onclick="showDeleteConfirm(' . $data->id . ')" type="button" class="text-white btn btn-danger" title="Delete">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </div>';
                })
                ->rawColumns(['description', 'action', 'status','image_url'])
                ->make(true);
        }

        return view('backend.layouts.cms.teach_with_syntax.index', compact('data'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('backend.layouts.cms.teach_with_syntax.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string',
            'description' => 'required|string',
            'image_url' => 'required|mimes:png,jpg',
        ]);

        // dd($request->all());

         if ($request->hasFile('image_url')) {

                $imageName = uploadImage($request->file('image_url'), 'become_tutor');
            }

        CMS::create([
            'page_name' =>  PageEnum::BECOME_TUTOR,
            'section_name' => SectionEnum::TEACH_WITH_SYNTAX_MASTERS,
            'title' => $request->title,
            'description' => $request->description,
            'image_url' => $imageName,
        ]);

        return redirect()->route('admin.cms.home.teach_with_syntax.index')->with('t-success', 'Home work created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {

    }

    public function updateTeachWithSyntax(Request $request){

        $request->validate([
            'title' => 'required|string',
            'sub_title' => 'required|string',
            'image_url' => 'required|mimes:png,jpg',
        ]);

        $data = CMS::where('section_name', SectionEnum::TEACH_WITH_SYNTAX_MASTER)->where('page_name',PageEnum::BECOME_TUTOR)->first();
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
            [
                'page_name' => PageEnum::BECOME_TUTOR,
                'section_name' => SectionEnum::TEACH_WITH_SYNTAX_MASTER,
            ],
            [
                'title' => $request->title,
                'sub_title' => $request->sub_title,
                'image_url' => $imageName,
            ]
        );

        return back()->with('t-success', 'why teach with syntax updated successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $data = CMS::find($id);

        return view('backend.layouts.cms.teach_with_syntax.edit',compact('data'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'title' => 'required|string',
            'description' => 'required|string',
            'image_url' => 'nullable|mimes:png,jpg',
        ]);

        $data = CMS::find($id);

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

        $data->title = $request->title;
        $data->description = $request->description;
        $data->image_url = $imageName;

        $data->save();

        return redirect()->route('admin.cms.home.teach_with_syntax.index')->with('t-success', 'Home work updated successfully.');

    }

    /**
     * Remove the specified resource from storage.
     */
     public function destroy(string $id)
    {
        $data = CMS::findOrFail($id);
          if ($data && $data->image_url) {
                    $previousImagePath = public_path($data->image_url);
                    if (file_exists($previousImagePath)) {
                        unlink($previousImagePath);
                    }
                }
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
