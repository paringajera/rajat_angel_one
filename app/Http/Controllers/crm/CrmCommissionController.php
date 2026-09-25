<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Crm\CrmCommission;
use App\Models\Crm\CrmPartner;
use App\Models\Crm\CrmProduct;

class CrmCommissionController extends Controller
{
    public function index(Request $request)
    {
        $query = CrmCommission::with(['partner', 'client', 'product', 'transaction']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('partner_id')) {
            $query->where('partner_id', $request->partner_id);
        }

        $commissions = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();

        $earnedCommission = CrmCommission::whereIn('status', ['Approved', 'Paid'])->sum('commission_amount');
        $pendingCommission = CrmCommission::where('status', 'Pending')->sum('commission_amount');
        $paidCommission = CrmCommission::where('status', 'Paid')->sum('commission_amount');

        $partners = CrmPartner::where('status', 'Active')->get();

        return view('content.crm.commissions.index', compact(
            'commissions', 'earnedCommission', 'pendingCommission', 'paidCommission', 'partners'
        ));
    }

    public function updateStatus(Request $request, $id)
    {
        $commission = CrmCommission::findOrFail($id);
        $status = $request->status;

        $commission->update([
            'status' => $status,
            'approval_date' => $status === 'Approved' ? now() : $commission->approval_date,
            'paid_date' => $status === 'Paid' ? now() : $commission->paid_date,
            'remarks' => $request->remarks ?? $commission->remarks,
        ]);

        if ($status === 'Paid' && $commission->partner_id) {
            $partner = CrmPartner::find($commission->partner_id);
            if ($partner) {
                $partner->increment('total_commission', $commission->commission_amount);
            }
        }

        return redirect()->back()->with('success', "Commission status updated to {$status}!");
    }
}
