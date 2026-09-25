@extends('layouts/layoutMaster')

@section('title', 'CRM - Financial Products Master')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">Financial Products Master</h4>
    <p class="text-muted mb-0">Equity, Mutual Funds, IPO, PMS, Insurance, Loans & Bonds Catalogue</p>
  </div>
  <div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal"><i class="ri-add-line me-1"></i> Add Product</button>
  </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible mb-4" role="alert">
  {{ session('success') }}
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<!-- PRODUCTS TABLE -->
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>Product Name</th>
          <th>Category</th>
          <th>Provider</th>
          <th>Min Investment</th>
          <th>Commission Type</th>
          <th>Commission Rate</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($products as $prod)
        <tr>
          <td class="fw-bold text-primary">{{ $prod->name }}</td>
          <td><span class="badge bg-label-info">{{ $prod->category }}</span></td>
          <td>{{ $prod->provider ?? 'Angel One' }}</td>
          <td class="fw-semibold">₹{{ number_format($prod->min_investment) }}</td>
          <td>{{ $prod->commission_type }}</td>
          <td class="fw-bold text-success">
            {{ $prod->commission_type == 'Percentage' ? $prod->commission_rate . '%' : '₹' . number_format($prod->commission_rate) }}
          </td>
          <td><span class="badge bg-label-success">{{ $prod->status }}</span></td>
          <td>
            <button class="btn btn-sm btn-icon btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editProdModal{{ $prod->id }}"><i class="ri-edit-line"></i></button>
          </td>
        </tr>

        <!-- EDIT PRODUCT MODAL -->
        <div class="modal fade" id="editProdModal{{ $prod->id }}" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog modal-lg">
            <div class="modal-content">
              <form action="{{ route('crm.products.update', $prod->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header">
                  <h5 class="modal-title">Edit Product: {{ $prod->name }}</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                  <div class="row g-3">
                    <div class="col-md-6">
                      <label class="form-label">Product Name</label>
                      <input type="text" name="name" class="form-control" value="{{ $prod->name }}" required>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label">Category</label>
                      <select name="category" class="form-select">
                        @foreach($categories as $cat)
                        <option value="{{ $cat }}" {{ $prod->category == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label">Commission Rate / Value</label>
                      <input type="number" step="0.01" name="commission_rate" class="form-control" value="{{ $prod->commission_rate }}">
                    </div>
                  </div>
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                  <button type="submit" class="btn btn-primary">Update Product</button>
                </div>
              </form>
            </div>
          </div>
        </div>
        @empty
        <tr><td colspan="8" class="text-center py-4 text-muted">No products configured.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer d-flex justify-content-end">{{ $products->links() }}</div>
</div>

<!-- ADD PRODUCT MODAL -->
<div class="modal fade" id="addProductModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form action="{{ route('crm.products.store') }}" method="POST">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title">Add New Financial Product</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Product Name *</label>
              <input type="text" name="name" class="form-control" required placeholder="e.g. Angel One Demat">
            </div>
            <div class="col-md-6">
              <label class="form-label">Category *</label>
              <select name="category" class="form-select" required>
                @foreach($categories as $cat)
                <option value="{{ $cat }}">{{ $cat }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Provider</label>
              <input type="text" name="provider" class="form-control" placeholder="e.g. Angel One / HDFC MF">
            </div>
            <div class="col-md-6">
              <label class="form-label">Minimum Investment (₹)</label>
              <input type="number" name="min_investment" class="form-control" placeholder="500">
            </div>
            <div class="col-md-6">
              <label class="form-label">Commission Type</label>
              <select name="commission_type" class="form-select">
                <option value="Percentage">Percentage (%)</option>
                <option value="Fixed">Fixed Amount (₹)</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Commission Rate / Value</label>
              <input type="number" step="0.01" name="commission_rate" class="form-control" placeholder="1.25 or 500">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save Product</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
