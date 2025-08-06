<?php

namespace App\Services;

use App\Models\TutorProfile;
use App\Models\UGCProfile;
use Stripe\StripeClient;

class StripeService
{
    protected $stripe;

    public function __construct()
    {
        $this->stripe = new StripeClient(config('services.stripe.secret_key'));
    }

    public function createOrRetrieveAccount(TutorProfile $tutorProfile)
    {
        if ($tutorProfile->stripe_account_id) {
            return $tutorProfile->stripe_account_id;
        }

        $account = $this->stripe->accounts->create([
            'type' => 'express',
            'capabilities' => [
                // 'card_payments' => ['requested' => true],
                'transfers' => ['requested' => true],
            ],
        ]);



        $tutorProfile->fill([
            'stripe_account_id' => $account->id,
            'stripe_account_status' => 'Pending',
        ])->save();

        return $account->id;
    }

    public function generateAccountLink(TutorProfile $tutorProfile, $stripeAccountId, $success_redirect_url, $cancel_redirect_url)
    {
        $accountLink = $this->stripe->accountLinks->create([
            'account' => $stripeAccountId,
            'refresh_url' => route('connect.cancel').'?id='.$stripeAccountId.'&userId='.$tutorProfile->id.'&success_redirect_url='.$success_redirect_url.'&cancel_redirect_url='.$cancel_redirect_url,
            'return_url' => route('connect.success').'?id='.$stripeAccountId.'&userId='.$tutorProfile->id.'&success_redirect_url='.$success_redirect_url.'&cancel_redirect_url='.$cancel_redirect_url,
            'type' => 'account_onboarding',
        ]);

        return $accountLink;
    }

    public function checkAndUpdateAccountStatus(TutorProfile $tutorProfile, $stripeAccountId, $successUrl, $cancelUrl)
    {
        $account = $this->stripe->accounts->retrieve($stripeAccountId);
        // return $ugcProfile;
        if (! $account->details_submitted || ! $account->payouts_enabled) {
            $tutorProfile->stripe_account_status  = 'Rejected';
            return redirect()->away($cancelUrl);
        }

        // dd($ugcProfile);

        $tutorProfile->stripe_account_status  = 'Enabled';

        $tutorProfile->save();
        // return $ugcProfile;

        return redirect($successUrl);
    }

    public function regenerateAccountLink(TutorProfile $tutorProfile, $stripeAccountId, $successUrl, $cancelUrl)
    {
        return $this->generateAccountLink($tutorProfile, $stripeAccountId, $successUrl, $cancelUrl)->url;
    }
}
