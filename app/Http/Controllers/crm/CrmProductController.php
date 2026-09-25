<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Crm\CrmProduct;

class CrmProductController extends Controller
{
    public function index(Request $request)
    {
        $query = CrmProduct::query();

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('provider', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }

        $products = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();
        $categories = ['Equity', 'Mutual Funds', 'IPO', 'Bonds', 'ETFs', 'Insurance', 'Loans', 'Fixed Deposits', 'PMS', 'AIF', 'NPS', 'Other'];

        return view('content.crm.products.index', compact('products', 'categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string',
            'provider' => 'nullable|string|max:255',
        ]);

        CrmProduct::create([
            'name' => $request->name,
            'category' => $request->category,
            'provider' => $request->provider,
            'description' => $request->description,
            'eligibility' => $request->eligibility,
            'min_investment' => $request->min_investment ?? 0.00,
            'max_investment' => $request->max_investment,
            'commission_type' => $request->commission_type ?? 'Percentage',
            'commission_rate' => $request->commission_rate ?? 0.00,
            'status' => $request->status ?? 'Active',
            'required_documents' => $request->required_documents ?? [],
        ]);

        return redirect()->route('crm.products.index')->with('success', 'Financial product created successfully!');
    }

    public function update(Request $request, $id)
    {
        $product = CrmProduct::findOrFail($id);

        $product->update([
            'name' => $request->name,
            'category' => $request->category,
            'provider' => $request->provider,
            'description' => $request->description,
            'eligibility' => $request->eligibility,
            'min_investment' => $request->min_investment ?? 0.00,
            'max_investment' => $request->max_investment,
            'commission_type' => $request->commission_type,
            'commission_rate' => $request->commission_rate ?? 0.00,
            'status' => $request->status,
            'required_documents' => $request->required_documents ?? [],
        ]);

        return redirect()->back()->with('success', 'Product updated successfully!');
    }

    public function destroy($id)
    {
        $product = CrmProduct::findOrFail($id);
        $product->delete();

        return redirect()->route('crm.products.index')->with('success', 'Product deleted successfully!');
    }
}
