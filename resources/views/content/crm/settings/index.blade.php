@extends('layouts/layoutMaster')

@section('title', 'CRM - Master Settings')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="fw-bold mb-1">CRM Master Settings & Configuration</h4>
    <p class="text-muted mb-0">Configure Lead sources, Pipeline stages, Product categories & Document types</p>
  </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible mb-4" role="alert">
  {{ session('success') }}
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="card">
  <div class="card-body">
    <form action="{{ route('crm.settings.update') }}" method="POST">
      @csrf
      <div class="row g-4">
        @foreach($settings as $key => $st)
        <div class="col-md-6">
          <label class="form-label fw-bold">{{ $st->label }}</label>
          @if($st->type === 'array')
          @php
            $arr = json_decode($st->value, true) ?? [];
            $strVal = implode(', ', $arr);
          @endphp
          <textarea name="{{ $key }}" class="form-control" rows="3">{{ $strVal }}</textarea>
          <small class="text-muted">Comma-separated list of items</small>
          @else
          <input type="text" name="{{ $key }}" class="form-control" value="{{ $st->value }}">
          @endif
        </div>
        @endforeach

        <div class="col-12 text-end">
          <button type="submit" class="btn btn-primary"><i class="ri-save-line me-1"></i> Save CRM Settings</button>
        </div>
      </div>
    </form>
  </div>
</div>
@endsection
