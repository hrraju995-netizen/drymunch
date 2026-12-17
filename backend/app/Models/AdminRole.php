<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdminRole extends Model
{
    public const PERMISSIONS = [
        'dashboard.view' => 'Dashboard & Overview',
        'products.manage' => 'Products & Inventory',
        'taxonomy.manage' => 'Categories, Sub-Categories & Brands',
        'orders.manage' => 'Orders, Courier Dispatch & Invoices',
        'customers.manage' => 'Customer Directory & Profiles',
        'promotions.manage' => 'Vouchers & Reviews',
        'appearance.manage' => 'Logo, Favicon, Menus, Theme & Sections',
        'pages.manage' => 'Dynamic CMS Pages',
        'marketing.manage' => 'SEO, Pixels, Meta CAPI & Reports',
        'settings.manage' => 'Shipping, Payments, SMS & Courier APIs',
        'staff.manage' => 'Roles, Permissions & Admin Staff',
    ];

    protected $fillable = [
        'name',
        'slug',
        'description',
        'permissions',
        'is_system',
    ];

    protected function casts(): array
    {
        return [
            'permissions' => 'array',
            'is_system' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'admin_role_id');
    }

    public function hasPermission(string $permission): bool
    {
        $perms = is_array($this->permissions) ? $this->permissions : [];
        if ($this->slug === 'super_admin' || in_array('*', $perms, true)) {
            return true;
        }

        return in_array($permission, $perms, true);
    }
}
