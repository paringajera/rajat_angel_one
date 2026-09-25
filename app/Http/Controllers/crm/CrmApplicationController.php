<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Crm\CrmApplication;
use App\Models\Crm\CrmClient;
use App\Models\Crm\CrmPartner;
use App\Models\Crm\CrmProduct;
use App\Models\Crm\CrmTransaction;
use App\Models\Crm\CrmRevenue;
use App\Models\Crm\CrmCommission;
use App\Models\User;

class CrmApplicationController extends Controller
{
    public function index(Request $request)
    {
        $query = CrmApplication::with(['client', 'partner', 'rm', 'product']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        if ($request->filled('partner_id')) {
            $query->where('partner_id', $request->partner_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('application_number', 'like', "%{$search}%")
                  ->orWhere('reference_number', 'like', "%{$search}%")
                  ->orWhereHas('client', function($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%")->orWhere('mobile', 'like', "%{$search}%");
                  });
            });
        }

        $applications = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();
        $clients = CrmClient::where('status', 'Active')->get();
        $products = CrmProduct::where('status', 'Active')->get();
        $partners = CrmPartner::where('status', 'Active')->get();
        $rms = User::where('status', 'Active')->get();

        return view('content.crm.applications.index', compact('applications', 'clients', 'products', 'partners', 'rms'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'client_id' => 'required|exists:crm_clients,id',
            'product_id' => 'required|exists:crm_products,id',
            'amount' => 'required|numeric|min:0',
        ]);

        $appNumber = 'APP-' . date('Y') . '-' . str_pad(CrmApplication::count() + 1, 4, '0', STR_PAD_LEFT);
        $client = CrmClient::findOrFail($request->client_id);

        $application = CrmApplication::create([
            'application_number' => $appNumber,
            'client_id' => $client->id,
            'partner_id' => $request->partner_id ?? $client->partner_id,
            'rm_id' => $request->rm_id ?? $client->rm_id,
            'product_id' => $request->product_id,
            'application_date' => $request->application_date ?? now(),
            'amount' => $request->amount,
            'reference_number' => $request->reference_number,
            'status' => $request->status ?? 'Submitted',
            'kyc_status' => $client->kyc_status,
            'document_status' => 'Uploaded',
            'remarks' => $request->remarks,
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('crm.applications.show', $application->id)->with('success', 'Product application submitted successfully!');
    }

    public function show($id)
    {
        $application = CrmApplication::with(['client.partner', 'partner', 'rm', 'product', 'documents', 'activities', 'notes'])->findOrFail($id);

        return view('content.crm.applications.show', compact('application'));
    }

    public function updateStatus(Request $request, $id)
    {
        $application = CrmApplication::findOrFail($id);
        $newStatus = $request->status;

        $application->update([
            'status' => $newStatus,
            'approval_date' => $newStatus === 'Approved' || $newStatus === 'Completed' ? now() : $application->approval_date,
            'remarks' => $request->remarks ?? $application->remarks,
        ]);

        // If completed/approved, auto generate transaction record & revenue
        if ($newStatus === 'Completed' || $newStatus === 'Approved') {
            $product = $application->product;
            
            // Calculate revenue and commission based on product
            $revAmount = $product->commission_type === 'Percentage' ? ($application->amount * ($product->commission_rate / 100)) : $product->commission_rate;
            $commAmount = $revAmount * 0.50; // 50% split to partner

            $txnNumber = 'TXN-' . date('Y') . '-' . str_pad(CrmTransaction::count() + 1, 4, '0', STR_PAD_LEFT);
            $txn = CrmTransaction::create([
                'transaction_number' => $txnNumber,
                'client_id' => $application->client_id,
                'partner_id' => $application->partner_id,
                'employee_id' => $application->rm_id,
                'product_id' => $application->product_id,
                'application_id' => $application->id,
                'transaction_type' => 'Buy',
                'amount' => $application->amount,
                'quantity' => 1.0000,
                'transaction_date' => now(),
                'reference_number' => $application->reference_number,
                'status' => 'Completed',
                'revenue_amount' => $revAmount,
                'commission_amount' => $commAmount,
                'remarks' => 'Generated from application completion #' . $application->application_number,
            ]);

            CrmRevenue::create([
                'transaction_id' => $txn->id,
                'client_id' => $application->client_id,
                'partner_id' => $application->partner_id,
                'employee_id' => $application->rm_id,
                'product_id' => $application->product_id,
                'gross_amount' => $application->amount,
                'revenue_amount' => $revAmount,
                'revenue_date' => now(),
                'status' => 'Realized',
            ]);

            if ($application->partner_id) {
                CrmCommission::create([
                    'transaction_id' => $txn->id,
                    'client_id' => $application->client_id,
                    'partner_id' => $application->partner_id,
                    'product_id' => $application->product_id,
                    'commission_type' => $product->commission_type,
                    'commission_rate' => $product->commission_rate,
                    'commission_amount' => $commAmount,
                    'status' => 'Approved',
                    'approval_date' => now(),
                ]);
            }
        }

        return redirect()->back()->with('success', "Application status updated to {$newStatus}!");
    }
}
