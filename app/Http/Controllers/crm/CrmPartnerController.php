<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Crm\CrmPartner;
use App\Models\Crm\CrmLead;
use App\Models\Crm\CrmClient;
use App\Models\Crm\CrmApplication;
use App\Models\Crm\CrmTransaction;
use App\Models\Crm\CrmRevenue;
use App\Models\Crm\CrmCommission;
use App\Models\User;

class CrmPartnerController extends Controller
{
    public function index(Request $request)
    {
        $query = CrmPartner::with(['rm', 'leads', 'clients']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('rm_id')) {
            $query->where('rm_id', $request->rm_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('partner_code', 'like', "%{$search}%")
                  ->orWhere('contact_person', 'like', "%{$search}%")
                  ->orWhere('mobile', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%");
            });
        }

        $partners = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();
        $rms = User::where('status', 'Active')->get();

        return view('content.crm.partners.index', compact('partners', 'rms'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'contact_person' => 'required|string|max:255',
            'mobile' => 'required|string|max:20',
            'email' => 'required|email|max:255',
        ]);

        $partnerCode = 'AP-' . strtoupper(substr($request->city ?? 'IND', 0, 3)) . '-' . str_pad(CrmPartner::count() + 1, 2, '0', STR_PAD_LEFT);

        $partner = CrmPartner::create([
            'partner_code' => $partnerCode,
            'name' => $request->name,
            'contact_person' => $request->contact_person,
            'mobile' => $request->mobile,
            'email' => $request->email,
            'address' => $request->address,
            'city' => $request->city,
            'state' => $request->state,
            'pincode' => $request->pincode,
            'joining_date' => $request->joining_date ?? now(),
            'status' => $request->status ?? 'Active',
            'rm_id' => $request->rm_id,
            'target_amount' => $request->target_amount ?? 0.00,
            'notes' => $request->notes,
        ]);

        return redirect()->route('crm.partners.show', $partner->id)->with('success', 'Financial Partner registered successfully!');
    }

    public function show($id)
    {
        $partner = CrmPartner::with([
            'rm', 'leads.assignedUser', 'prospects', 'clients.rm', 'applications.product',
            'transactions.product', 'revenues', 'commissions.product', 'activities.assignedUser', 'documents'
        ])->findOrFail($id);

        $rms = User::where('status', 'Active')->get();

        return view('content.crm.partners.show', compact('partner', 'rms'));
    }

    public function update(Request $request, $id)
    {
        $partner = CrmPartner::findOrFail($id);

        $partner->update([
            'name' => $request->name,
            'contact_person' => $request->contact_person,
            'mobile' => $request->mobile,
            'email' => $request->email,
            'address' => $request->address,
            'city' => $request->city,
            'state' => $request->state,
            'pincode' => $request->pincode,
            'joining_date' => $request->joining_date,
            'status' => $request->status,
            'rm_id' => $request->rm_id,
            'target_amount' => $request->target_amount ?? $partner->target_amount,
            'notes' => $request->notes,
        ]);

        return redirect()->back()->with('success', 'Partner details updated successfully!');
    }

    public function destroy($id)
    {
        $partner = CrmPartner::findOrFail($id);
        $partner->delete();

        return redirect()->route('crm.partners.index')->with('success', 'Partner profile deleted!');
    }
}
