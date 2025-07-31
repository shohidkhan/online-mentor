<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StudentProfile;
use Illuminate\Http\Request;
use App\Traits\ApiResponse;

class StudentController extends Controller
{
    use ApiResponse;

    public function index()
    {
        $students = StudentProfile::all();

        if(!$students){
            return $this->error([],'Students not found',404);
        }

        return $this->success($students,'Students fetched successfully.',200);
    }

    public function show($id)
    {
        $student = StudentProfile::with('subjects')->find($id);

        if (!$student) {
            return $this->error('Student not found', 404);
        }

        return $this->success($student, 'Student profile fetched successfully',200);
    }
}
