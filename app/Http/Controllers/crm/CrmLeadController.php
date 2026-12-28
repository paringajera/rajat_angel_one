<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Crm\CrmLead;
use App\Models\Crm\CrmPartner;
use App\Models\Crm\CrmProduct;
use App\Models\Crm\CrmCampaign;
use App\Models\Crm\CrmProspect;
use App\Models\Crm\CrmClient;
use App\Models\Crm\CrmActivity;
use App\Models\Crm\CrmNote;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class CrmLeadController extends Controller
{
    public function index(Request $request)
    {
        $query = CrmLead::with(['assignedUser', 'partner', 'product', 'campaign']);

        $user = Auth::user();
        if ($user && !$user->isAdmin()) {
            $query->where('assigned_to', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('source')) {
            $query->where('source', $request->source);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('assigned_to')) {
            $query->where('assigned_to', $request->assigned_to);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('mobile', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('lead_number', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%");
            });
        }

        $leads = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();
        
        $partners = CrmPartner::where('status', 'Active')->get();
        $products = CrmProduct::where('status', 'Active')->get();
        $campaigns = CrmCampaign::where('status', 'Active')->get();
        $users = User::where('status', 'Active')->get();

        return view('content.crm.leads.index', compact('leads', 'partners', 'products', 'campaigns', 'users'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'mobile' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'investment_capacity' => 'nullable|numeric',
        ]);

        // Duplicate check
        $duplicate = CrmLead::where('mobile', $request->mobile)
            ->orWhere(function($q) use ($request) {
                if ($request->filled('email')) {
                    $q->where('email', $request->email);
                }
            })->first();

        if ($duplicate) {
            return redirect()->back()->with('error', "Duplicate lead detected! Lead #{$duplicate->lead_number} with same mobile/email already exists.");
        }

        $leadNumber = 'LD-' . date('Y') . '-' . str_pad(CrmLead::count() + 1, 4, '0', STR_PAD_LEFT);

        $lead = CrmLead::create([
            'lead_number' => $leadNumber,
            'name' => $request->name,
            'mobile' => $request->mobile,
            'alternate_mobile' => $request->alternate_mobile,
            'email' => $request->email,
            'gender' => $request->gender,
            'dob' => $request->dob,
            'city' => $request->city,
            'state' => $request->state,
            'address' => $request->address,
            'pincode' => $request->pincode,
            'source' => $request->source ?? 'Website',
            'campaign_id' => $request->campaign_id,
            'product_id' => $request->product_id,
            'investment_capacity' => $request->investment_capacity ?? 0,
            'assigned_to' => $request->assigned_to,
            'partner_id' => $request->partner_id,
            'priority' => $request->priority ?? 'Medium',
            'status' => $request->status ?? 'New',
            'next_followup_date' => $request->next_followup_date,
            'remarks' => $request->remarks,
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('crm.leads.index')->with('success', 'Lead created successfully!');
    }

    public function show($id)
    {
        $lead = CrmLead::with(['assignedUser', 'partner', 'product', 'campaign', 'activities.assignedUser', 'notes.creator', 'prospect'])->findOrFail($id);
        $user = Auth::user();
        if ($user && !$user->isAdmin() && (int) $lead->assigned_to !== (int) $user->id) {
            abort(403, 'You do not have access to this lead.');
        }
        $users = User::where('status', 'Active')->get();
        $products = CrmProduct::where('status', 'Active')->get();

        return view('content.crm.leads.show', compact('lead', 'users', 'products'));
    }

    public function update(Request $request, $id)
    {
        $lead = CrmLead::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'mobile' => 'required|string|max:20',
        ]);

        $lead->update([
            'name' => $request->name,
            'mobile' => $request->mobile,
            'alternate_mobile' => $request->alternate_mobile,
            'email' => $request->email,
            'gender' => $request->gender,
            'dob' => $request->dob,
            'city' => $request->city,
            'state' => $request->state,
            'address' => $request->address,
            'pincode' => $request->pincode,
            'source' => $request->source,
            'campaign_id' => $request->campaign_id,
            'product_id' => $request->product_id,
            'investment_capacity' => $request->investment_capacity ?? 0,
            'assigned_to' => $request->assigned_to,
            'partner_id' => $request->partner_id,
            'priority' => $request->priority,
            'status' => $request->status,
            'next_followup_date' => $request->next_followup_date,
            'remarks' => $request->remarks,
        ]);

        return redirect()->back()->with('success', 'Lead updated successfully!');
    }

    public function destroy($id)
    {
        $lead = CrmLead::findOrFail($id);
        $lead->delete();

        return redirect()->route('crm.leads.index')->with('success', 'Lead deleted successfully!');
    }

    public function bulkAssign(Request $request)
    {
        $request->validate([
            'lead_ids' => 'required|array',
            'assigned_to' => 'required|exists:users,id',
        ]);

        CrmLead::whereIn('id', $request->lead_ids)->update(['assigned_to' => $request->assigned_to]);

        return redirect()->back()->with('success', 'Leads assigned successfully!');
    }

    public function convert(Request $request, $id)
    {
        $lead = CrmLead::findOrFail($id);

        $convertType = $request->input('convert_type', 'prospect'); // prospect or client

        if ($convertType === 'client') {
            $clientCode = 'CL-ANG-' . str_pad(CrmClient::count() + 1001, 4, '0', STR_PAD_LEFT);
            $client = CrmClient::create([
                'client_code' => $clientCode,
                'name' => $lead->name,
                'mobile' => $lead->mobile,
                'email' => $lead->email,
                'gender' => $lead->gender,
                'dob' => $lead->dob,
                'city' => $lead->city,
                'state' => $lead->state,
                'address' => $lead->address,
                'pincode' => $lead->pincode,
                'partner_id' => $lead->partner_id,
                'rm_id' => $lead->assigned_to,
                'status' => 'Active',
            ]);

            $lead->update(['status' => 'Converted']);

            return redirect()->route('crm.clients.show', $client->id)->with('success', "Lead #{$lead->lead_number} successfully converted to Client #{$client->client_code}!");
        } else {
            $prospectNumber = 'PR-' . date('Y') . '-' . str_pad(CrmProspect::count() + 1, 4, '0', STR_PAD_LEFT);
            $prospect = CrmProspect::create([
                'prospect_number' => $prospectNumber,
                'lead_id' => $lead->id,
                'name' => $lead->name,
                'mobile' => $lead->mobile,
                'email' => $lead->email,
                'partner_id' => $lead->partner_id,
                'rm_id' => $lead->assigned_to,
                'product_id' => $lead->product_id,
                'investment_capacity' => $lead->investment_capacity,
                'expected_investment' => $lead->investment_capacity,
                'pipeline_stage' => 'Interested',
            ]);

            $lead->update(['status' => 'Interested']);

            return redirect()->route('crm.prospects.index')->with('success', "Lead #{$lead->lead_number} converted to Prospect #{$prospect->prospect_number}!");
        }
    }
}
