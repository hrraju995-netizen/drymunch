<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminRoleStaffController extends Controller
{
    public function roles(): View
    {
        $roles = AdminRole::withCount('users')->orderBy('id')->get();
        $permissions = AdminRole::PERMISSIONS;

        return view('admin.roles', compact('roles', 'permissions'));
    }

    public function roleStore(Request $request): RedirectResponse
    {
        $allowedKeys = array_keys(AdminRole::PERMISSIONS);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['string', Rule::in($allowedKeys)],
        ]);

        $actor = $request->user();
        $requestedPerms = array_values(array_unique($validated['permissions']));
        if (!$actor->isSuperAdmin()) {
            foreach ($requestedPerms as $perm) {
                if (!$actor->hasAdminPermission($perm)) {
                    return back()->with('error', "You cannot grant permission \"{$perm}\" that you do not hold.");
                }
            }
        }

        $baseSlug = Str::slug($validated['name'], '_') ?: 'custom_role';
        if ($baseSlug === 'super_admin') {
            $baseSlug = 'custom_super_role';
        }
        $slug = $baseSlug;
        $counter = 2;
        while (AdminRole::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}_{$counter}";
            $counter++;
        }

        AdminRole::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'permissions' => $requestedPerms,
            'is_system' => false,
        ]);

        return back()->with('success', "Role \"{$validated['name']}\" created.");
    }

    public function roleUpdate(Request $request, int $id): RedirectResponse
    {
        $role = AdminRole::findOrFail($id);

        if ($role->slug === 'super_admin') {
            return back()->with('error', 'Super Admin always retains full unrestricted permissions.');
        }

        $allowedKeys = array_keys(AdminRole::PERMISSIONS);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['string', Rule::in($allowedKeys)],
        ]);

        $actor = $request->user();
        $requestedPerms = array_values(array_unique($validated['permissions']));
        if (!$actor->isSuperAdmin()) {
            if ($role->hasPermission('staff.manage') && !$actor->isSuperAdmin()) {
                return back()->with('error', 'Only a Super Admin can modify roles with staff management access.');
            }
            foreach ($requestedPerms as $perm) {
                if (!$actor->hasAdminPermission($perm)) {
                    return back()->with('error', "You cannot grant permission \"{$perm}\" that you do not hold.");
                }
            }
        }

        $role->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'permissions' => $requestedPerms,
        ]);

        return back()->with('success', "Permissions updated for \"{$role->name}\".");
    }

    public function roleDestroy(int $id): RedirectResponse
    {
        $role = AdminRole::withCount('users')->findOrFail($id);

        if ($role->is_system) {
            return back()->with('error', 'Built-in system roles cannot be deleted.');
        }

        if ($role->users_count > 0) {
            return back()->with('error', 'Reassign staff members from this role before deleting it.');
        }

        $name = $role->name;
        $role->delete();

        return back()->with('success', "Role \"{$name}\" deleted.");
    }

    public function staff(): View
    {
        $staff = User::with('adminRole')
            ->where('role', 'admin')
            ->orderBy('id')
            ->get();

        $roles = AdminRole::orderBy('id')->get();

        return view('admin.staff', compact('staff', 'roles'));
    }

    public function staffStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'admin_role_id' => ['required', 'integer', 'exists:admin_roles,id'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $actor = $request->user();
        $targetRole = AdminRole::findOrFail((int) $validated['admin_role_id']);
        if (!$actor->isSuperAdmin() && ($targetRole->slug === 'super_admin' || $targetRole->hasPermission('staff.manage'))) {
            return back()->with('error', 'Only a Super Admin can assign Super Admin or Staff Management roles.');
        }

        User::create([
            'name' => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
            'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
            'password' => Hash::make($validated['password']),
            'role' => 'admin',
            'admin_role_id' => (int) $validated['admin_role_id'],
            'is_active' => true,
        ]);

        return back()->with('success', "Staff account for \"{$validated['name']}\" created.");
    }

    public function staffUpdate(Request $request, int $id): RedirectResponse
    {
        $member = User::with('adminRole')->where('role', 'admin')->findOrFail($id);
        $actor = $request->user();

        if ($member->isSuperAdmin() && !$actor->isSuperAdmin()) {
            return back()->with('error', 'Only a Super Admin can modify a Super Admin account.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($member->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'admin_role_id' => ['required', 'integer', 'exists:admin_roles,id'],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $newRole = AdminRole::findOrFail((int) $validated['admin_role_id']);
        if (!$actor->isSuperAdmin() && ($newRole->slug === 'super_admin' || $newRole->hasPermission('staff.manage'))) {
            return back()->with('error', 'Only a Super Admin can assign Super Admin or Staff Management roles.');
        }

        if ((int) auth()->id() === $member->id && !$request->boolean('is_active')) {
            return back()->with('error', 'You cannot deactivate your own active session account.');
        }

        if ((int) auth()->id() === $member->id && !$newRole->hasPermission('staff.manage')) {
            return back()->with('error', 'You cannot remove Team & Roles permission from your own account.');
        }

        $wasActiveSuper = $member->isSuperAdmin();
        $willRemainActiveSuper = $request->boolean('is_active') && ($newRole->slug === 'super_admin' || in_array('*', is_array($newRole->permissions) ? $newRole->permissions : [], true));
        if ($wasActiveSuper && !$willRemainActiveSuper) {
            $otherSuperCount = User::where('role', 'admin')
                ->where('is_active', true)
                ->where('id', '!=', $member->id)
                ->whereHas('adminRole', fn ($q) => $q->where('slug', 'super_admin'))
                ->count();
            if ($otherSuperCount === 0) {
                return back()->with('error', 'At least one active Super Admin account must remain.');
            }
        }

        $payload = [
            'name' => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
            'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
            'admin_role_id' => (int) $validated['admin_role_id'],
            'is_active' => $request->boolean('is_active'),
        ];

        if (!empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $member->update($payload);

        if (!$request->boolean('is_active') || !empty($validated['password'])) {
            $member->tokens()->delete();
        }

        return back()->with('success', "Staff member \"{$member->name}\" updated.");
    }

    public function staffDestroy(Request $request, int $id): RedirectResponse
    {
        $member = User::with('adminRole')->where('role', 'admin')->findOrFail($id);
        $actor = $request->user();

        if ($member->isSuperAdmin() && !$actor->isSuperAdmin()) {
            return back()->with('error', 'Only a Super Admin can delete a Super Admin account.');
        }

        if ((int) auth()->id() === $member->id) {
            return back()->with('error', 'You cannot delete your own active account.');
        }

        if ($member->isSuperAdmin()) {
            $otherSuperCount = User::where('role', 'admin')
                ->where('is_active', true)
                ->where('id', '!=', $member->id)
                ->whereHas('adminRole', fn ($q) => $q->where('slug', 'super_admin'))
                ->count();
            if ($otherSuperCount === 0) {
                return back()->with('error', 'Cannot delete the last active Super Admin account.');
            }
        }

        $member->tokens()->delete();
        $name = $member->name;
        $member->delete();

        return back()->with('success', "Staff account \"{$name}\" removed.");
    }
}
