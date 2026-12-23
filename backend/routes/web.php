<?php

use App\Http\Controllers\Admin\AdminAppearanceController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminCustomerController;
use App\Http\Controllers\Admin\AdminIntegrationsController;
use App\Http\Controllers\Admin\AdminInvoiceController;
use App\Http\Controllers\Admin\AdminNotificationController;
use App\Http\Controllers\Admin\AdminPanelController;
use App\Http\Controllers\Admin\AdminRoleStaffController;
use App\Http\Controllers\Admin\AdminStoreManagementController;
use App\Http\Controllers\Admin\AdminTaxonomyController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('admin.dashboard'));

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

    Route::middleware(['auth', 'admin.web'])->group(function () {
        Route::get('/', [AdminPanelController::class, 'dashboard'])->middleware('admin.perm:dashboard.view')->name('dashboard');
        Route::get('/notifications/orders', [AdminNotificationController::class, 'orders'])->name('notifications.orders');
        Route::post('/notifications/mark-read', [AdminNotificationController::class, 'markRead'])->name('notifications.read');

        Route::middleware('admin.perm:orders.manage')->group(function () {
            Route::get('/orders', [AdminPanelController::class, 'orders'])->name('orders');
            Route::post('/orders/bulk', [AdminPanelController::class, 'ordersBulk'])->name('orders.bulk');
            Route::get('/orders/bulk-invoices', [AdminInvoiceController::class, 'bulk'])->name('orders.bulk_invoices');
            Route::get('/orders/{id}', [AdminPanelController::class, 'orderShow'])->name('orders.show');
            Route::get('/orders/{id}/invoice', [AdminInvoiceController::class, 'show'])->name('orders.invoice');
            Route::patch('/orders/{id}/status', [AdminPanelController::class, 'orderUpdateStatus'])->name('orders.status');
            Route::post('/orders/{id}/dispatch', [AdminPanelController::class, 'orderDispatchCourier'])->name('orders.dispatch');
        });

        Route::middleware('admin.perm:products.manage')->group(function () {
            Route::get('/products', [AdminPanelController::class, 'products'])->name('products');
            Route::get('/products/create', [AdminPanelController::class, 'productCreate'])->name('products.create');
            Route::post('/products/bulk', [AdminPanelController::class, 'productsBulk'])->name('products.bulk');
            Route::post('/products', [AdminPanelController::class, 'productStore'])->name('products.store');
            Route::get('/products/{id}', [AdminPanelController::class, 'productShow'])->whereNumber('id')->name('products.show');
            Route::get('/products/{id}/edit', [AdminPanelController::class, 'productEdit'])->whereNumber('id')->name('products.edit');
            Route::patch('/products/{id}/full', [AdminPanelController::class, 'productFullUpdate'])->whereNumber('id')->name('products.full.update');
            Route::patch('/products/{id}', [AdminPanelController::class, 'productToggle'])->whereNumber('id')->name('products.update');
            Route::delete('/products/{id}', [AdminPanelController::class, 'productDestroy'])->whereNumber('id')->name('products.destroy');
            Route::patch('/variants/{variantId}', [AdminPanelController::class, 'variantUpdate'])->name('variants.update');
        });

        Route::middleware('admin.perm:taxonomy.manage')->group(function () {
            Route::get('/categories', [AdminTaxonomyController::class, 'categories'])->name('categories');
            Route::post('/categories/bulk', [AdminTaxonomyController::class, 'categoriesBulk'])->name('categories.bulk');
            Route::post('/categories', [AdminTaxonomyController::class, 'categoryStore'])->name('categories.store');
            Route::post('/categories/{id}/toggle-menu', [AdminTaxonomyController::class, 'categoryToggleMenu'])->name('categories.toggle_menu');
            Route::patch('/categories/{id}', [AdminTaxonomyController::class, 'categoryUpdate'])->name('categories.update');
            Route::delete('/categories/{id}', [AdminTaxonomyController::class, 'categoryDestroy'])->name('categories.destroy');

            Route::get('/brands', [AdminTaxonomyController::class, 'brands'])->name('brands');
            Route::post('/brands/bulk', [AdminTaxonomyController::class, 'brandsBulk'])->name('brands.bulk');
            Route::post('/brands', [AdminTaxonomyController::class, 'brandStore'])->name('brands.store');
            Route::patch('/brands/{id}', [AdminTaxonomyController::class, 'brandUpdate'])->name('brands.update');
            Route::delete('/brands/{id}', [AdminTaxonomyController::class, 'brandDestroy'])->name('brands.destroy');
        });

        Route::middleware('admin.perm:customers.manage')->group(function () {
            Route::get('/customers', [AdminCustomerController::class, 'index'])->name('customers');
            Route::post('/customers/bulk', [AdminCustomerController::class, 'bulk'])->name('customers.bulk');
            Route::post('/customers', [AdminCustomerController::class, 'store'])->name('customers.store');
            Route::get('/customers/export', [AdminCustomerController::class, 'exportCsv'])->name('customers.export');
            Route::get('/customers/{identifier}', [AdminCustomerController::class, 'show'])->name('customers.show');
            Route::patch('/customers/{userId}', [AdminCustomerController::class, 'update'])->name('customers.update');
        });

        Route::middleware('admin.perm:promotions.manage')->group(function () {
            Route::get('/vouchers', [AdminPanelController::class, 'vouchers'])->name('vouchers');
            Route::post('/vouchers/bulk', [AdminPanelController::class, 'vouchersBulk'])->name('vouchers.bulk');
            Route::post('/vouchers', [AdminPanelController::class, 'voucherStore'])->name('vouchers.store');
            Route::patch('/vouchers/{id}', [AdminPanelController::class, 'voucherUpdate'])->whereNumber('id')->name('vouchers.update');
            Route::patch('/vouchers/{id}/toggle', [AdminPanelController::class, 'voucherToggle'])->name('vouchers.toggle');
            Route::delete('/vouchers/{id}', [AdminPanelController::class, 'voucherDestroy'])->name('vouchers.destroy');

            Route::get('/reviews', [AdminPanelController::class, 'reviews'])->name('reviews');
            Route::post('/reviews/bulk', [AdminPanelController::class, 'reviewsBulk'])->name('reviews.bulk');
            Route::patch('/reviews/{id}', [AdminPanelController::class, 'reviewUpdate'])->name('reviews.update');
            Route::delete('/reviews/{id}', [AdminPanelController::class, 'reviewDestroy'])->name('reviews.destroy');
        });

        Route::middleware('admin.perm:settings.manage')->group(function () {
            Route::get('/integrations/couriers', [AdminIntegrationsController::class, 'couriers'])->name('integrations.couriers');
            Route::post('/integrations/couriers/{provider}', [AdminIntegrationsController::class, 'saveCourier'])->name('integrations.couriers.save');

            Route::get('/integrations/payments', [AdminIntegrationsController::class, 'payments'])->name('integrations.payments');
            Route::post('/integrations/payments/toggles', [AdminIntegrationsController::class, 'savePaymentToggles'])->name('integrations.payments.toggles');
            Route::post('/integrations/payments/{gateway}', [AdminIntegrationsController::class, 'savePaymentGateway'])->name('integrations.payments.gateway');
            Route::post('/integrations/sms', [AdminIntegrationsController::class, 'saveSmsGateway'])->name('integrations.sms.save');
            Route::post('/integrations/sms/test', [AdminIntegrationsController::class, 'testSmsGateway'])->name('integrations.sms.test');

            Route::get('/shipping', [AdminIntegrationsController::class, 'shipping'])->name('shipping');
            Route::post('/shipping', [AdminIntegrationsController::class, 'saveShipping'])->name('shipping.save');
        });

        Route::middleware('admin.perm:appearance.manage')->group(function () {
            Route::get('/appearance/theme', [AdminAppearanceController::class, 'theme'])->name('appearance.theme');
            Route::post('/appearance/theme', [AdminAppearanceController::class, 'saveTheme'])->name('appearance.theme.save');
            Route::post('/appearance/theme/reset', [AdminAppearanceController::class, 'resetTheme'])->name('appearance.theme.reset');

            Route::get('/appearance/header-footer', [AdminAppearanceController::class, 'headerFooter'])->name('appearance.header_footer');
            Route::post('/appearance/header-footer', [AdminAppearanceController::class, 'saveHeaderFooter'])->name('appearance.header_footer.save');

            Route::get('/appearance/sections', [AdminAppearanceController::class, 'sections'])->name('appearance.sections');
            Route::post('/appearance/sections', [AdminAppearanceController::class, 'saveSections'])->name('appearance.sections.save');

            Route::get('/appearance/storefront', [AdminAppearanceController::class, 'storefront'])->name('appearance.storefront');
            Route::post('/appearance/storefront', [AdminAppearanceController::class, 'saveStorefront'])->name('appearance.storefront.save');
        });

        Route::middleware('admin.perm:pages.manage')->group(function () {
            Route::get('/pages', [AdminStoreManagementController::class, 'pages'])->name('pages');
            Route::get('/pages/create', [AdminStoreManagementController::class, 'pageCreate'])->name('pages.create');
            Route::post('/pages/bulk', [AdminStoreManagementController::class, 'pagesBulk'])->name('pages.bulk');
            Route::post('/pages', [AdminStoreManagementController::class, 'pageStore'])->name('pages.store');
            Route::get('/pages/{id}', [AdminStoreManagementController::class, 'pageShow'])->whereNumber('id')->name('pages.show');
            Route::get('/pages/{id}/edit', [AdminStoreManagementController::class, 'pageEdit'])->whereNumber('id')->name('pages.edit');
            Route::patch('/pages/{id}', [AdminStoreManagementController::class, 'pageUpdate'])->whereNumber('id')->name('pages.update');
            Route::delete('/pages/{id}', [AdminStoreManagementController::class, 'pageDestroy'])->whereNumber('id')->name('pages.destroy');

            Route::get('/faqs', [AdminStoreManagementController::class, 'faqs'])->name('faqs');
            Route::post('/faqs', [AdminStoreManagementController::class, 'faqStore'])->name('faqs.store');
            Route::post('/faqs/bulk', [AdminStoreManagementController::class, 'faqsBulk'])->name('faqs.bulk');
            Route::patch('/faqs/{id}', [AdminStoreManagementController::class, 'faqUpdate'])->whereNumber('id')->name('faqs.update');
            Route::delete('/faqs/{id}', [AdminStoreManagementController::class, 'faqDestroy'])->whereNumber('id')->name('faqs.destroy');
        });

        Route::middleware('admin.perm:marketing.manage')->group(function () {
            Route::get('/marketing/pixels', [AdminStoreManagementController::class, 'pixels'])->name('marketing.pixels');
            Route::post('/marketing/pixels', [AdminStoreManagementController::class, 'savePixels'])->name('marketing.pixels.save');

            Route::get('/seo', [AdminStoreManagementController::class, 'seo'])->name('seo');
            Route::post('/seo', [AdminStoreManagementController::class, 'saveSeo'])->name('seo.save');

            Route::get('/reports', [AdminStoreManagementController::class, 'reports'])->name('reports');
            Route::get('/reports/export-orders', [AdminStoreManagementController::class, 'exportOrdersCsv'])->name('reports.export');
        });

        Route::middleware('admin.perm:staff.manage')->group(function () {
            Route::get('/roles', [AdminRoleStaffController::class, 'roles'])->name('roles');
            Route::post('/roles', [AdminRoleStaffController::class, 'roleStore'])->name('roles.store');
            Route::patch('/roles/{id}', [AdminRoleStaffController::class, 'roleUpdate'])->name('roles.update');
            Route::delete('/roles/{id}', [AdminRoleStaffController::class, 'roleDestroy'])->name('roles.destroy');

            Route::get('/staff', [AdminRoleStaffController::class, 'staff'])->name('staff');
            Route::post('/staff', [AdminRoleStaffController::class, 'staffStore'])->name('staff.store');
            Route::patch('/staff/{id}', [AdminRoleStaffController::class, 'staffUpdate'])->name('staff.update');
            Route::delete('/staff/{id}', [AdminRoleStaffController::class, 'staffDestroy'])->name('staff.destroy');
        });
    });
});
