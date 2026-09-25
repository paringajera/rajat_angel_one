<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Crm\CrmKyc;
use App\Models\Crm\CrmClient;

class CrmKycController extends Controller
{
    public function index(Request $request)
    {
        $query = CrmKyc::with(['client', 'verifier']);

        if ($request->filled('kyc_status')) {
            $query->where('kyc_status', $request->kyc_status);
        }

        $kycList = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();

        $pendingKyc = CrmKyc::where('kyc_status', 'Pending')->count();
        $submittedKyc = CrmKyc::where('kyc_status', 'Submitted')->count();
        $verifiedKyc = CrmKyc::where('kyc_status', 'Verified')->count();
        $rejectedKyc = CrmKyc::where('kyc_status', 'Rejected')->count();

        return view('content.crm.kyc.index', compact(
            'kycList', 'pendingKyc', 'submittedKyc', 'verifiedKyc', 'rejectedKyc'
        ));
    }

    public function updateStatus(Request $request, $id)
    {
        $kyc = CrmKyc::findOrFail($id);
        $status = $request->kyc_status;

        $kyc->update([
            'kyc_status' => $status,
            'pan_status' => $request->pan_status ?? $kyc->pan_status,
            'address_status' => $request->address_status ?? $kyc->address_status,
            'bank_status' => $request->bank_status ?? $kyc->bank_status,
            'risk_profile' => $request->risk_profile ?? $kyc->risk_profile,
            'verification_date' => $status === 'Verified' ? now() : null,
            'verified_by' => auth()->id(),
            'remarks' => $request->remarks,
        ]);

        if ($kyc->client) {
            $kyc->client->update(['kyc_status' => $status, 'risk_profile' => $kyc->risk_profile]);
        }

        return redirect()->back()->with('success', "KYC status updated to {$status}!");
    }
}
