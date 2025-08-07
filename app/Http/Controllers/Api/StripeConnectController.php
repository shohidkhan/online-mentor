<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TutorProfile;
use App\Services\StripeService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Pusher\ApiErrorException;

class StripeConnectController extends Controller
{
        use ApiResponse;

    protected $stripeService;

    public function __construct(StripeService $stripeService)
    {
        $this->stripeService = $stripeService;
    }

    public function connect(Request $request){

        // return 'ok';
        $validator = Validator::make($request->all(), [
            'success_redirect_url' => 'required|url',
            'cancel_redirect_url' => 'required|url',
        ]);

        if($validator->fails()) {
            return $this->error($validator->errors(), $validator->errors()->first(), 422);
        }

        $tutorProfile = TutorProfile::where('user_id', auth()->user()->id)->first();

        if (! $tutorProfile) {
            return $this->error([], 'Please complete your profile before connect your stripe account.', 404);
        }

        // return $tutorProfile;

        if ($tutorProfile->stripe_account_status == 'Enabled' ) {
            return $this->error([], 'Your account is already connected.', 409);
        }

        try {
            $stripeAccountId = $this->stripeService->createOrRetrieveAccount($tutorProfile);

            // return $stripeAccountId;
            $onBoardingLink = $this->stripeService->generateAccountLink($tutorProfile, $stripeAccountId, $request->success_redirect_url, $request->cancel_redirect_url);

            return response()->json([
                'onBoardingLink' => $onBoardingLink->url,
            ]);
        } catch (ApiErrorException $e) {
            return $this->error([], $e->getMessage(), 500);
        }
    }

    public function success(Request $request)
    {
        // dd($request->get('userId'));
        $tutorProfile = TutorProfile::find( $request->get('userId'));

        // return $request->get('userId');
        if (! $tutorProfile) {
            return $this->error([], 'Please complete your profile before connect your stripe account.', 404);
        }
        // $tutorProfile->stripe_account_status = 'Enabled';

        // return $tutorProfile;

        return $this->stripeService->checkAndUpdateAccountStatus(
            $tutorProfile,
            $request->get('id'),
            $request->get('success_redirect_url'),
            $request->get('cancel_redirect_url')
        );
    }

    public function cancel(Request $request)
    {
        $tutorProfile = TutorProfile::where( $request->get('userId'))->first();
        // dd($tutorProfile);

        if (! $tutorProfile) {
            return $this->error([], 'Please complete your profile before connect your stripe account.', 404);
        }
        $link = $this->stripeService->regenerateAccountLink($tutorProfile, $request->id, $request->get('success_redirect_url'), $request->get('cancel_redirect_url'));

        return redirect($link);
    }
}
