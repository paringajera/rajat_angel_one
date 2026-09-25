<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Crm\CrmProspect;
use App\Models\Crm\CrmPartner;
use App\Models\Crm\CrmProduct;
use App\Models\User;

class CrmProspectController extends Controller
{
    public function index(Request $request)
    {
        $query = CrmProspect::with(['lead', 'partner', 'rm', 'product']);

        if ($request->filled('pipeline_stage')) {
            $query->where('pipeline_stage', $request->pipeline_stage);
        }

        if ($request->filled('rm_id')) {
            $query->where('rm_id', $request->rm_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('mobile', 'like', "%{$search}%")
                  ->orWhere('prospect_number', 'like', "%{$search}%");
            });
        }

        $prospects = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();
        $partners = CrmPartner::where('status', 'Active')->get();
        $products = CrmProduct::where('status', 'Active')->get();
        $rms = User::where('status', 'Active')->get();

        return view('content.crm.prospects.index', compact('prospects', 'partners', 'products', 'rms'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'mobile' => 'required|string|max:20',
        ]);

        $prospectNumber = 'PR-' . date('Y') . '-' . str_pad(CrmProspect::count() + 1, 4, '0', STR_PAD_LEFT);

        CrmProspect::create([
            'prospect_number' => $prospectNumber,
            'name' => $request->name,
            'mobile' => $request->mobile,
            'email' => $request->email,
            'partner_id' => $request->partner_id,
            'rm_id' => $request->rm_id,
            'product_id' => $request->product_id,
            'investment_capacity' => $request->investment_capacity ?? 0,
            'risk_profile' => $request->risk_profile ?? 'Moderate',
            'expected_investment' => $request->expected_investment ?? 0,
            'expected_closing_date' => $request->expected_closing_date,
            'pipeline_stage' => $request->pipeline_stage ?? 'New',
            'next_followup_date' => $request->next_followup_date,
            'notes' => $request->notes,
        ]);

        return redirect()->route('crm.prospects.index')->with('success', 'Prospect created successfully!');
    }

    public function update(Request $request, $id)
    {
        $prospect = CrmProspect::findOrFail($id);

        $prospect->update([
            'name' => $request->name,
            'mobile' => $request->mobile,
            'email' => $request->email,
            'partner_id' => $request->partner_id,
            'rm_id' => $request->rm_id,
            'product_id' => $request->product_id,
            'investment_capacity' => $request->investment_capacity ?? 0,
            'risk_profile' => $request->risk_profile,
            'expected_investment' => $request->expected_investment ?? 0,
            'expected_closing_date' => $request->expected_closing_date,
            'pipeline_stage' => $request->pipeline_stage,
            'next_followup_date' => $request->next_followup_date,
            'notes' => $request->notes,
        ]);

        return redirect()->back()->with('success', 'Prospect updated successfully!');
    }

    public function destroy($id)
    {
        $prospect = CrmProspect::findOrFail($id);
        $prospect->delete();

        return redirect()->route('crm.prospects.index')->with('success', 'Prospect deleted successfully!');
    }
}
