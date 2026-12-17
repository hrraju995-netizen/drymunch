@extends('admin.layout')

@section('title', 'Admin Staff — Dry Munch Admin')
@section('heading', 'Admin Staff & Team Members')
@section('subheading', 'Create team logins and assign specific roles (Super Admin, Store Manager, Order Manager, etc.)')

@section('actions')
    <a href="{{ route('admin.roles') }}" class="btn btn-outline">Configure Roles</a>
    <button type="button" class="btn btn-primary" data-modal-open="add-staff-modal">+ Add Staff Member</button>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <h2>Team Accounts ({{ $staff->count() }})</h2>
        <span class="help-text" style="margin:0;">Each staff member logs in at <code>/admin/login</code> and only sees modules allowed by their role.</span>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Staff Member</th>
                    <th>Contact</th>
                    <th>Assigned Role</th>
                    <th>Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($staff as $member)
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <span style="width:36px;height:36px;border-radius:10px;background:#122911;color:#F5A623;font-weight:800;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">
                                    {{ strtoupper(substr($member->name, 0, 1)) }}
                                </span>
                                <div>
                                    <strong>{{ $member->name }}</strong>
                                    @if ((int) auth()->id() === $member->id)
                                        <span class="badge badge-blue">You</span>
                                    @endif
                                    <div style="font-size:11.5px;color:#646B61;">Joined {{ $member->created_at?->format('d M Y') }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div>{{ $member->email }}</div>
                            <small style="color:#646B61;">{{ $member->phone ?: 'No phone' }}</small>
                        </td>
                        <td>
                            <span class="badge {{ $member->isSuperAdmin() ? 'badge-amber' : 'badge-green' }}">
                                {{ $member->roleLabel() }}
                            </span>
                        </td>
                        <td>
                            <span class="badge {{ $member->is_active ? 'badge-green' : 'badge-red' }}">
                                {{ $member->is_active ? 'Active' : 'Suspended' }}
                            </span>
                        </td>
                        <td style="text-align:right;">
                            <div class="inline-form" style="justify-content:flex-end;">
                                <button type="button" class="btn btn-outline btn-sm" data-modal-open="edit-staff-{{ $member->id }}">Edit / Role</button>
                                @if ((int) auth()->id() !== $member->id)
                                    <form method="POST" action="{{ route('admin.staff.destroy', $member->id) }}" data-confirm="Remove staff account {{ $member->name }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Add Staff Modal --}}
<div id="add-staff-modal" class="dm-modal-backdrop">
    <div class="dm-modal">
        <div class="dm-modal-head">
            <h3>Add New Admin / Staff Member</h3>
            <button type="button" class="dm-modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST" action="{{ route('admin.staff.store') }}">
            @csrf
            <div class="form-row">
                <div>
                    <label class="field">Full Name *</label>
                    <input type="text" name="name" placeholder="e.g. Tariqul Islam" required>
                </div>
                <div>
                    <label class="field">Email Address *</label>
                    <input type="email" name="email" placeholder="tariq@drymunch.com" required>
                </div>
            </div>
            <div class="form-row">
                <div>
                    <label class="field">Phone Number</label>
                    <input type="tel" name="phone" placeholder="017XXXXXXXX">
                </div>
                <div>
                    <label class="field">Assign Role *</label>
                    <select name="admin_role_id" required>
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}">{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div style="margin-bottom:18px;">
                <label class="field">Login Password (min 6 chars) *</label>
                <input type="password" name="password" placeholder="Create a strong password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Create Staff Account</button>
        </form>
    </div>
</div>

{{-- Edit Staff Modals --}}
@foreach ($staff as $member)
    <div id="edit-staff-{{ $member->id }}" class="dm-modal-backdrop">
        <div class="dm-modal">
            <div class="dm-modal-head">
                <h3>Edit Staff — {{ $member->name }}</h3>
                <button type="button" class="dm-modal-close" data-modal-close>&times;</button>
            </div>
            <form method="POST" action="{{ route('admin.staff.update', $member->id) }}">
                @csrf
                @method('PATCH')
                <div class="form-row">
                    <div>
                        <label class="field">Full Name *</label>
                        <input type="text" name="name" value="{{ $member->name }}" required>
                    </div>
                    <div>
                        <label class="field">Email Address *</label>
                        <input type="email" name="email" value="{{ $member->email }}" required>
                    </div>
                </div>
                <div class="form-row">
                    <div>
                        <label class="field">Phone</label>
                        <input type="tel" name="phone" value="{{ $member->phone }}">
                    </div>
                    <div>
                        <label class="field">Assigned Role *</label>
                        <select name="admin_role_id" required>
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}" @selected((int) $member->admin_role_id === $role->id)>{{ $role->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div>
                        <label class="field">Account Status</label>
                        <select name="is_active">
                            <option value="1" @selected($member->is_active)>Active</option>
                            <option value="0" @selected(!$member->is_active)>Suspended</option>
                        </select>
                    </div>
                    <div>
                        <label class="field">New Password (leave blank to keep)</label>
                        <input type="password" name="password" placeholder="Optional reset">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Save Staff Changes</button>
            </form>
        </div>
    </div>
@endforeach
@endsection
