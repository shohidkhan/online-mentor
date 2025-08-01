<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use App\Models\Report;
use Illuminate\Support\Facades\Mail;
use App\Mail\ReportSubmitted;
use App\Mail\ContactAdminMail;
use App\Traits\ApiResponse;

class ReportController extends Controller
{
    use ApiResponse;
    
    public function reportProblem(Request $request)
    {
        $user = auth()->user();

        $validator = Validator::make($request->all(), [
            'type' => 'required|string|max:255',
            'description' => 'required|string|max:1000',
        ]);

        if($validator->fails()){
            return $this->error($validator->errors(), 'Validation errors', 422);
        }

        $report = Report::create([
            'user_id'       => $user->id,
            'type'          => $request->type,
            'description'   => $request->description
        ]);

        Mail::to(env('MAIL_FROM_ADDRESS'))->send(new ReportSubmitted($report));

        return $this->success($report,'Report submitted successfully',200);
    }


    public function contactAdmin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:2000',
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors(),$validator->errors()->first(), 422);
        }

        $user = auth()->user();

        $adminEmail = env('MAIL_FROM_ADDRESS');

        Mail::to($adminEmail)->send(new ContactAdminMail($user, $request->subject, $request->message));

        return $this->success([],'Your message has been sent to the admin successfully.',200);
    }
}
