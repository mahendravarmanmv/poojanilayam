<?php

namespace App\Http\Controllers\Web\Customer;

use App\Http\Controllers\Controller;
use App\Services\Account\CustomerAccount;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** My Donations: the devotee's offerings and printable receipts. */
class CustomerDonationController extends Controller
{
    public function index(Request $request, CustomerAccount $account): View
    {
        $base = $account->donationsQuery();
        $paid = (clone $base)->whereIn('status', ['successful', 'success', 'paid', 'completed']);

        $donations = (clone $base)
            ->with(['donationType:id,name', 'donationCampaign:id,name', 'temple:id,name', 'receipt'])
            ->latest('id')
            ->paginate(8)
            ->withQueryString();

        return view('frontend.account.donations.index', [
            'donations' => $donations,
            'totalGiven' => (float) (clone $paid)->sum('amount'),
            'paidCount' => (clone $paid)->count(),
            'firstGiven' => (clone $paid)->min('paid_at'),
        ]);
    }

    public function show(CustomerAccount $account, string $donation): View
    {
        $record = $account->donationsQuery()
            ->where('donation_id', $donation)
            ->with(['donationType:id,name', 'donationCampaign:id,name', 'temple:id,name', 'receipt', 'payments'])
            ->firstOrFail();

        return view('frontend.account.donations.show', ['donation' => $record]);
    }
}
