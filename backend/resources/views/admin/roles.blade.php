@extends('admin.layout')

@section('title', 'Roles & Permissions — Dry Munch Admin')
@section('heading', 'Admin Roles & Permissions (RBAC)')
@section('subheading', 'Define exactly which modules each admin or staff role can access')

@section('actions')
    <a href="{{ route('admin.staff') }}" class="btn btn-outline">Manage Staff Accounts</a>
    <button type="button" class="btn btn-primary" data-modal-open="create-role-modal">+ Create New Role</button>
@endsection

@section('content')
<div class="grid grid-2">
    @foreach ($roles as $role)
        @php
            $isSuper = $role->slug === 'super_admin';
            $rolePerms = is_array($role->permissions) ? $role->permissions : [];
        @endphp
        <div class="card" style="margin-bottom:0;display:flex;flex-direction:column;justify-content:space-between;">
            <div>
                <div class="card-header">
                    <div>
                        <h2 style="margin-bottom:2px;">{{ $role->name }}</h2>
                        <small style="color:#646B61;">Slug: <code>{{ $role->slug }}</code> • {{ $role->users_count }} staff</small>
                    </div>
                    <span class="badge {{ $isSuper ? 'badge-amber' : ($role->is_system ? 'badge-green' : 'badge-blue') }}">
                        {{ $isSuper ? 'Unrestricted' : ($role->is_system ? 'System Role' : 'Custom Role') }}
                    </span>
                </div>

                @if ($role->description)
                    <p style="font-size:13px;color:#4E544C;margin-bottom:12px;">{{ $role->description }}</p>
                @endif

                <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:16px;">
                    @if ($isSuper || in_array('*', $rolePerms, true))
                        <span class="badge badge-amber">✓ All Modules &amp; Full Access</span>
                    @else
                        @foreach ($permissions as $key => $label)
                            @if (in_array($key, $rolePerms, true))
                                <span class="badge badge-green">✓ {{ $label }}</span>
                            @endif
                        @endforeach
                    @endif
                </div>
            </div>

            <div style="display:flex;justify-content:space-between;align-items:center;padding-top:12px;border-top:1px solid #F3F0E8;">
                @if ($isSuper)
                    <span class="help-text" style="margin:0;">Always retains full system access.</span>
                @else
                    <button type="button" class="btn btn-outline btn-sm" data-modal-open="edit-role-{{ $role->id }}">Edit Permissions</button>
                    @if (!$role->is_system)
                        <form method="POST" action="{{ route('admin.roles.destroy', $role->id) }}" data-confirm="Delete role {{ $role->name }}?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    @endif
                @endif
            </div>
        </div>
    @endforeach
</div>

{{-- Create Role Modal --}}
<div id="create-role-modal" class="dm-modal-backdrop">
    <div class="dm-modal">
        <div class="dm-modal-head">
            <h3>Create Custom Admin Role</h3>
            <button type="button" class="dm-modal-close" data-modal-close>&times;</button>
        </div>
        <form method="POST" action="{{ route('admin.roles.store') }}">
            @csrf
            <div style="margin-bottom:12px;">
                <label class="field">Role Name *</label>
                <input type="text" name="name" placeholder="e.g. Warehouse Dispatcher" required>
            </div>
            <div style="margin-bottom:14px;">
                <label class="field">Description</label>
                <input type="text" name="description" placeholder="Short note about what this team member handles">
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                <label class="field" style="margin:0;">Module Permissions *</label>
                <div class="inline-form">
                    <button type="button" class="btn btn-outline btn-sm" onclick="toggleAllPerms('create-role-perms', true)">Select All</button>
                    <button type="button" class="btn btn-outline btn-sm" onclick="toggleAllPerms('create-role-perms', false)">Clear</button>
                </div>
            </div>
            <div id="create-role-perms" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:8px;margin-bottom:18px;">
                @foreach ($permissions as $key => $label)
                    <label style="display:flex;align-items:center;gap:8px;padding:9px 11px;border:1px solid #E5E0D5;border-radius:10px;background:#FAF9F5;cursor:pointer;font-size:12.5px;font-weight:600;">
                        <input type="checkbox" name="permissions[]" value="{{ $key }}">
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Create Role</button>
        </form>
    </div>
</div>

{{-- Edit Role Modals --}}
@foreach ($roles as $role)
    @if ($role->slug !== 'super_admin')
        @php $rolePerms = is_array($role->permissions) ? $role->permissions : []; @endphp
        <div id="edit-role-{{ $role->id }}" class="dm-modal-backdrop">
            <div class="dm-modal">
                <div class="dm-modal-head">
                    <h3>Edit Role — {{ $role->name }}</h3>
                    <button type="button" class="dm-modal-close" data-modal-close>&times;</button>
                </div>
                <form method="POST" action="{{ route('admin.roles.update', $role->id) }}">
                    @csrf
                    @method('PATCH')
                    <div style="margin-bottom:12px;">
                        <label class="field">Role Name *</label>
                        <input type="text" name="name" value="{{ $role->name }}" required>
                    </div>
                    <div style="margin-bottom:14px;">
                        <label class="field">Description</label>
                        <input type="text" name="description" value="{{ $role->description }}">
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                        <label class="field" style="margin:0;">Allowed Modules *</label>
                        <div class="inline-form">
                            <button type="button" class="btn btn-outline btn-sm" onclick="toggleAllPerms('edit-role-perms-{{ $role->id }}', true)">Select All</button>
                            <button type="button" class="btn btn-outline btn-sm" onclick="toggleAllPerms('edit-role-perms-{{ $role->id }}', false)">Clear</button>
                        </div>
                    </div>
                    <div id="edit-role-perms-{{ $role->id }}" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:8px;margin-bottom:18px;">
                        @foreach ($permissions as $key => $label)
                            <label style="display:flex;align-items:center;gap:8px;padding:9px 11px;border:1px solid #E5E0D5;border-radius:10px;background:#FAF9F5;cursor:pointer;font-size:12.5px;font-weight:600;">
                                <input type="checkbox" name="permissions[]" value="{{ $key }}" @checked(in_array($key, $rolePerms, true))>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Save Permissions</button>
                </form>
            </div>
        </div>
    @endif
@endforeach

@push('scripts')
<script>
function toggleAllPerms(containerId, checked) {
    document.querySelectorAll(`#${containerId} input[type="checkbox"]`).forEach(cb => cb.checked = checked);
}
</script>
@endpush
@endsection
