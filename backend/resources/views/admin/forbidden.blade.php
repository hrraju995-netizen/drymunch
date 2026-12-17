@extends('admin.layout')

@section('title', 'Access Restricted — Dry Munch Admin')
@section('heading', 'Access Restricted')
@section('subheading', 'Your assigned staff role does not include access to this module.')

@section('content')
<div class="card" style="max-width:560px; margin:24px auto; text-align:center; padding:34px 28px;">
    <div style="width:52px;height:52px;border-radius:14px;background:#FEF2F2;color:#B91C1C;display:flex;align-items:center;justify-content:center;margin:0 auto 14px;font-weight:800;font-size:22px;">!</div>
    <h2 style="font-size:20px;margin-bottom:8px;">Permission Required</h2>
    <p style="color:#646B61;font-size:13.5px;margin-bottom:18px;">
        Your role (<strong>{{ auth()->user()->roleLabel() }}</strong>) does not have the
        <code>{{ $permission }}</code> permission. Ask a Super Admin to update your role permissions if needed.
    </p>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-primary">← Back to Dashboard</a>
</div>
@endsection
