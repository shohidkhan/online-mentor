<?php

namespace App\Http\Controllers\Web\Backend\Subject;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use Illuminate\Http\Request;
use Yajra\DataTables\DataTables;

class SubjectController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $slots = Subject::latest()->get();
        if ($request->ajax()) {
            $slots = Subject::latest()->get();

            return DataTables::of($slots)
                ->addIndexColumn()
                ->addColumn('image',function ($data){
                    return '<img src="'.asset($data->image).'" class="img-fluid" width="50" height="50" alt="">';
                })
                ->addColumn('action', function ($data) {
                    return '<div class="text-center"><div class="btn-group btn-group-sm" role="group" aria-label="Basic example">
                                <a href="'.route('admin.subject.edit', ['subject' => $data->id]).'" class="text-white btn btn-primary" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="#" onclick="showDeleteConfirm('.$data->id.')" type="button" class="text-white btn btn-danger" title="Delete">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </div>';
                })
                ->rawColumns(['image', 'action', 'status', 'starts_at', 'type'])
                ->make(true);
        }
        return view('backend.layouts.subject.index', compact('slots'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('backend.layouts.subject.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'image' => 'required|mimes:jpg,jpeg,png',
        ]);

        $imageName = null;
        if($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = uploadImage($image, 'subject');
        }

        Subject::create([
            'name' => $request->name,
            'image' => $imageName
        ]);

        return redirect()->route('admin.subject.index')->with('t-success', 'Subject created successfully');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $data = Subject::findOrFail($id);
        return view('backend.layouts.subject.edit', compact('data'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'image' => 'mimes:jpg,jpeg,png',
        ]);

        $subject = Subject::findOrFail($id);
        $imageName  = null;

        if($request->hasFile('image')) {
            if ($subject->image) {
                $previousImagePath = public_path($subject->image);
                if (file_exists($previousImagePath)) {
                    unlink($previousImagePath);
                }
            }

            $image = $request->file('image');
            $imageName = uploadImage($image, 'subject');
        }else {
            $imageName = $subject->image;
        }

        $subject->update([
            'name' => $request->name,
            'image' => $imageName
        ]);

        return redirect()->route('admin.subject.index')->with('t-success', 'Subject updated successfully');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $data = Subject::findOrFail($id);
        if($data->image) {
            $previousImagePath = public_path($data->image);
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
}