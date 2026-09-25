<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Crm\CrmTransaction;
use App\Models\Crm\CrmClient;
use App\Models\Crm\CrmPartner;
use App\Models\Crm\CrmProduct;
use App\Models\Crm\CrmRevenue;
use App\Models\Crm\CrmCommission;
use App\Models\User;

class CrmTransactionController extends Controller
{
    public function index(Request $request)
    {
        $query = CrmTransaction::with(['client', 'partner', 'employee', 'product']);

        if ($request->filled('transaction_type')) {
            $query->where('transaction_type', $request->transaction_type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('transaction_number', 'like', "%{$search}%")
                  ->orWhere('reference_number', 'like', "%{$search}%")
                  ->orWhereHas('client', function($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%")->orWhere('mobile', 'like', "%{$search}%");
                  });
            });
        }

        $transactions = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();
        $clients = CrmClient::where('status', 'Active')->get();
        $products = CrmProduct::where('status', 'Active')->get();
        $partners = CrmPartner::where('status', 'Active')->get();
        $employees = User::where('status', 'Active')->get();

        return view('content.crm.transactions.index', compact('transactions', 'clients', 'products', 'partners', 'employees'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'client_id' => 'required|exists:crm_clients,id',
            'product_id' => 'required|exists:crm_products,id',
            'transaction_type' => 'required|string',
            'amount' => 'required|numeric|min:0',
        ]);

        $txnNumber = 'TXN-' . date('Y') . '-' . str_pad(CrmTransaction::count() + 1, 4, '0', STR_PAD_LEFT);
        $client = CrmClient::findOrFail($request->client_id);
        $product = CrmProduct::findOrFail($request->product_id);

        $revAmount = $product->commission_type === 'Percentage' ? ($request->amount * ($product->commission_rate / 100)) : $product->commission_rate;
        $commAmount = $revAmount * 0.50;

        $transaction = CrmTransaction::create([
            'transaction_number' => $txnNumber,
            'client_id' => $client->id,
            'partner_id' => $request->partner_id ?? $client->partner_id,
            'employee_id' => $request->employee_id ?? $client->rm_id,
            'product_id' => $product->id,
            'transaction_type' => $request->transaction_type,
            'amount' => $request->amount,
            'quantity' => $request->quantity ?? 1.0000,
            'transaction_date' => $request->transaction_date ?? now(),
            'reference_number' => $request->reference_number,
            'status' => $request->status ?? 'Completed',
            'revenue_amount' => $revAmount,
            'commission_amount' => $commAmount,
            'remarks' => $request->remarks,
        ]);

        // Auto record revenue & commission
        CrmRevenue::create([
            'transaction_id' => $transaction->id,
            'client_id' => $client->id,
            'partner_id' => $transaction->partner_id,
            'employee_id' => $transaction->employee_id,
            'product_id' => $product->id,
            'gross_amount' => $request->amount,
            'revenue_amount' => $revAmount,
            'revenue_date' => $transaction->transaction_date,
            'status' => 'Realized',
        ]);

        if ($transaction->partner_id) {
            CrmCommission::create([
                'transaction_id' => $transaction->id,
                'client_id' => $client->id,
                'partner_id' => $transaction->partner_id,
                'product_id' => $product->id,
                'commission_type' => $product->commission_type,
                'commission_rate' => $product->commission_rate,
                'commission_amount' => $commAmount,
                'status' => 'Pending',
            ]);
        }

        return redirect()->route('crm.transactions.index')->with('success', 'Transaction recorded successfully!');
    }
}
