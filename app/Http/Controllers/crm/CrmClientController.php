<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Crm\CrmClient;
use App\Models\Crm\CrmPartner;
use App\Models\Crm\CrmProduct;
use App\Models\Crm\CrmApplication;
use App\Models\Crm\CrmTransaction;
use App\Models\Crm\CrmPortfolio;
use App\Models\Crm\CrmRevenue;
use App\Models\Crm\CrmDocument;
use App\Models\Crm\CrmKyc;
use App\Models\Crm\CrmServiceRequest;
use App\Models\Crm\CrmActivity;
use App\Models\Crm\CrmNote;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class CrmClientController extends Controller
{
    public function index(Request $request)
    {
        $query = CrmClient::with(['partner', 'rm', 'applications', 'portfolios']);

        $user = Auth::user();
        if ($user && !$user->isAdmin()) {
            $query->where('rm_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('kyc_status')) {
            $query->where('kyc_status', $request->kyc_status);
        }

        if ($request->filled('partner_id')) {
            $query->where('partner_id', $request->partner_id);
        }

        if ($request->filled('rm_id')) {
            $query->where('rm_id', $request->rm_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('mobile', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('client_code', 'like', "%{$search}%")
                  ->orWhere('pan', 'like', "%{$search}%")
                  ->orWhere('trading_client_code', 'like', "%{$search}%");
            });
        }

        $clients = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();
        $partners = CrmPartner::where('status', 'Active')->get();
        $rms = User::where('status', 'Active')->get();

        return view('content.crm.clients.index', compact('clients', 'partners', 'rms'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'mobile' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'pan' => 'nullable|string|max:10',
        ]);

        $clientCode = 'CL-ANG-' . str_pad(CrmClient::count() + 1001, 4, '0', STR_PAD_LEFT);

        $client = CrmClient::create([
            'client_code' => $clientCode,
            'name' => $request->name,
            'mobile' => $request->mobile,
            'email' => $request->email,
            'gender' => $request->gender,
            'dob' => $request->dob,
            'pan' => strtoupper($request->pan),
            'aadhaar_last4' => $request->aadhaar_last4,
            'city' => $request->city,
            'state' => $request->state,
            'address' => $request->address,
            'pincode' => $request->pincode,
            'partner_id' => $request->partner_id,
            'rm_id' => $request->rm_id,
            'trading_client_code' => $request->trading_client_code,
            'dp_id' => $request->dp_id,
            'demat_account_no' => $request->demat_account_no,
            'bank_name' => $request->bank_name,
            'bank_account_no' => $request->bank_account_no,
            'bank_ifsc' => $request->bank_ifsc,
            'occupation' => $request->occupation,
            'annual_income' => $request->annual_income,
            'risk_profile' => $request->risk_profile ?? 'Moderate',
            'total_aum' => $request->total_aum ?? 0.00,
            'kyc_status' => $request->kyc_status ?? 'Pending',
            'status' => $request->status ?? 'Active',
            'notes' => $request->notes,
        ]);

        // Auto create KYC record if missing
        CrmKyc::firstOrCreate(['client_id' => $client->id], [
            'kyc_status' => $client->kyc_status,
            'risk_profile' => $client->risk_profile,
        ]);

        return redirect()->route('crm.clients.show', $client->id)->with('success', 'Client 360 profile created successfully!');
    }

    public function show($id)
    {
        $client = CrmClient::with([
            'partner', 'rm', 'applications.product', 'transactions.product',
            'portfolios.product', 'revenues.product', 'documents.uploader',
            'kyc.verifier', 'serviceRequests.assignedUser', 'activities.assignedUser',
            'notesList.creator', 'tasks.assignedUser'
        ])->findOrFail($id);

        $user = Auth::user();
        if ($user && !$user->isAdmin() && (int) $client->rm_id !== (int) $user->id) {
            abort(403, 'You do not have access to this client.');
        }

        $products = CrmProduct::where('status', 'Active')->get();
        $partners = CrmPartner::where('status', 'Active')->get();
        $rms = User::where('status', 'Active')->get();

        return view('content.crm.clients.show', compact('client', 'products', 'partners', 'rms'));
    }

    public function update(Request $request, $id)
    {
        $client = CrmClient::findOrFail($id);

        $client->update([
            'name' => $request->name,
            'mobile' => $request->mobile,
            'email' => $request->email,
            'gender' => $request->gender,
            'dob' => $request->dob,
            'pan' => strtoupper($request->pan),
            'aadhaar_last4' => $request->aadhaar_last4,
            'city' => $request->city,
            'state' => $request->state,
            'address' => $request->address,
            'pincode' => $request->pincode,
            'partner_id' => $request->partner_id,
            'rm_id' => $request->rm_id,
            'trading_client_code' => $request->trading_client_code,
            'dp_id' => $request->dp_id,
            'demat_account_no' => $request->demat_account_no,
            'bank_name' => $request->bank_name,
            'bank_account_no' => $request->bank_account_no,
            'bank_ifsc' => $request->bank_ifsc,
            'occupation' => $request->occupation,
            'annual_income' => $request->annual_income,
            'risk_profile' => $request->risk_profile,
            'total_aum' => $request->total_aum ?? $client->total_aum,
            'kyc_status' => $request->kyc_status,
            'status' => $request->status,
            'notes' => $request->notes,
        ]);

        return redirect()->back()->with('success', 'Client details updated successfully!');
    }

    public function destroy($id)
    {
        $client = CrmClient::findOrFail($id);
        $client->delete();

        return redirect()->route('crm.clients.index')->with('success', 'Client profile deleted successfully!');
    }
}
