<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\Order;
use App\Models\User;
use App\Services\HtmlSanitizer;
use App\Services\PhoneNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminCustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $type = trim((string) $request->input('type', 'all'));

        $allCustomers = $this->buildUnifiedCustomers();

        $stats = [
            'total' => $allCustomers->count(),
            'registered' => $allCustomers->where('is_registered', true)->count(),
            'guest' => $allCustomers->where('is_registered', false)->count(),
            'revenue_bdt' => $allCustomers->sum('total_spent_bdt'),
        ];

        $filtered = $allCustomers->filter(function (array $c) use ($search, $type) {
            if ($type === 'registered' && !$c['is_registered']) {
                return false;
            }
            if ($type === 'guest' && $c['is_registered']) {
                return false;
            }
            if ($search !== '') {
                $needle = mb_strtolower($search);
                $haystack = mb_strtolower(implode(' ', [
                    $c['name'],
                    $c['phone'],
                    $c['email'],
                    $c['district'],
                    $c['thana'],
                    $c['street'],
                ]));
                if (!str_contains($haystack, $needle)) {
                    return false;
                }
            }
            return true;
        })->values();

        return view('admin.customers', [
            'customers' => $filtered,
            'stats' => $stats,
            'search' => $search,
            'type' => $type,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:160', 'unique:users,email'],
            'street' => ['nullable', 'string', 'max:255'],
            'district' => ['nullable', 'string', 'max:100'],
            'thana' => ['nullable', 'string', 'max:100'],
            'post_office' => ['nullable', 'string', 'max:100'],
            'post_code' => ['nullable', 'string', 'max:30'],
        ]);

        $normalizedPhone = PhoneNormalizer::normalize($validated['phone']) ?: trim($validated['phone']);

        if (User::where('phone', $normalizedPhone)->exists()) {
            return back()->with('error', "A customer account with phone {$normalizedPhone} already exists.");
        }

        $email = trim((string) ($validated['email'] ?? ''));
        if ($email === '') {
            $digits = preg_replace('/\D+/', '', $normalizedPhone) ?: Str::random(8);
            $email = "customer_{$digits}@drymunch.local";
        }

        DB::transaction(function () use ($validated, $normalizedPhone, $email) {
            $user = User::create([
                'name' => $validated['name'],
                'phone' => $normalizedPhone,
                'email' => strtolower($email),
                'password' => Hash::make(Str::random(16)),
                'role' => 'customer',
                'is_active' => true,
            ]);

            if (!empty($validated['street']) || !empty($validated['district'])) {
                Address::create([
                    'user_id' => $user->id,
                    'label' => 'Primary',
                    'street' => $validated['street'] ?? 'Address not specified',
                    'district' => $validated['district'] ?? 'Dhaka (ঢাকা)',
                    'thana' => $validated['thana'] ?? 'Dhaka Metro',
                    'post_office' => $validated['post_office'] ?? null,
                    'post_code' => $validated['post_code'] ?? '1200',
                    'is_default' => true,
                ]);
            }
        });

        return back()->with('success', "Customer \"{$validated['name']}\" added to directory.");
    }

    public function show(string $identifier): View
    {
        $user = null;
        $orders = collect();
        $profile = [
            'identifier' => $identifier,
            'is_registered' => false,
            'name' => 'Guest Customer',
            'phone' => '',
            'email' => '',
            'is_active' => true,
            'joined_at' => null,
            'addresses' => collect(),
            'primary_address' => null,
        ];

        if (str_starts_with($identifier, 'u-')) {
            $userId = (int) substr($identifier, 2);
            $user = User::with(['addresses'])->where('role', 'customer')->findOrFail($userId);

            $phoneKey = $this->phoneKey((string) $user->phone);
            $orders = Order::with('items')
                ->where(function ($q) use ($user, $phoneKey) {
                    $q->where('user_id', $user->id);
                    if ($phoneKey !== '') {
                        $q->orWhere('customer_phone', 'like', "%{$phoneKey}");
                    }
                })
                ->latest('id')
                ->get();

            $defaultAddr = $user->addresses->sortByDesc('is_default')->first();
            $profile = [
                'identifier' => "u-{$user->id}",
                'is_registered' => true,
                'user_id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone ?: ($orders->first()?->customer_phone ?? '—'),
                'email' => $user->email ?: ($orders->first()?->customer_email ?? '—'),
                'is_active' => $user->is_active,
                'joined_at' => $user->created_at,
                'addresses' => $user->addresses,
                'primary_address' => $defaultAddr,
            ];
        } elseif (str_starts_with($identifier, 'p-')) {
            $digits = preg_replace('/\D+/', '', substr($identifier, 2));
            abort_if($digits === '', 404);
            $phoneKey = strlen($digits) > 10 ? substr($digits, -10) : $digits;

            $orders = Order::with('items')
                ->where('customer_phone', 'like', "%{$phoneKey}")
                ->latest('id')
                ->get();

            abort_if($orders->isEmpty(), 404);
            $latest = $orders->first();

            $profile = [
                'identifier' => $identifier,
                'is_registered' => false,
                'user_id' => null,
                'name' => trim("{$latest->customer_first_name} {$latest->customer_last_name}") ?: 'Guest Buyer',
                'phone' => $latest->customer_phone,
                'email' => $latest->customer_email ?: '—',
                'is_active' => true,
                'joined_at' => $orders->last()?->created_at,
                'addresses' => collect(),
                'primary_address' => (object) [
                    'label' => 'Latest Shipping',
                    'street' => $latest->shipping_street,
                    'thana' => $latest->shipping_thana,
                    'post_office' => $latest->shipping_post_office,
                    'post_code' => $latest->shipping_post_code,
                    'district' => $latest->shipping_district,
                ],
            ];
        } else {
            abort(404);
        }

        $summary = [
            'orders_count' => $orders->count(),
            'delivered_count' => $orders->where('order_status', 'delivered')->count(),
            'total_spent_bdt' => $orders->where('order_status', '!=', 'cancelled')->sum('total_payable_bdt'),
            'last_order_at' => $orders->first()?->created_at,
        ];

        return view('admin.customer-show', compact('profile', 'orders', 'summary', 'user'));
    }

    public function update(Request $request, int $userId): RedirectResponse
    {
        $user = User::where('role', 'customer')->findOrFail($userId);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($user->id)],
            'is_active' => ['required', 'boolean'],
            'street' => ['nullable', 'string', 'max:255'],
            'district' => ['nullable', 'string', 'max:100'],
            'thana' => ['nullable', 'string', 'max:100'],
            'post_office' => ['nullable', 'string', 'max:100'],
            'post_code' => ['nullable', 'string', 'max:30'],
        ]);

        $user->update([
            'name' => $validated['name'],
            'phone' => PhoneNormalizer::normalize($validated['phone']) ?: trim($validated['phone']),
            'email' => strtolower(trim($validated['email'])),
            'is_active' => $request->boolean('is_active'),
        ]);

        if (!empty($validated['street']) || !empty($validated['district'])) {
            $addr = $user->addresses()->where('is_default', true)->first() ?: $user->addresses()->first();
            $addrPayload = [
                'label' => 'Primary',
                'street' => $validated['street'] ?? ($addr?->street ?: ''),
                'district' => $validated['district'] ?? ($addr?->district ?: 'Dhaka (ঢাকা)'),
                'thana' => $validated['thana'] ?? ($addr?->thana ?: ''),
                'post_office' => $validated['post_office'] ?? $addr?->post_office,
                'post_code' => $validated['post_code'] ?? ($addr?->post_code ?: ''),
                'is_default' => true,
            ];
            if ($addr) {
                $addr->update($addrPayload);
            } else {
                $user->addresses()->create($addrPayload);
            }
        }

        return back()->with('success', "Customer \"{$user->name}\" profile updated.");
    }

    public function exportCsv(): StreamedResponse
    {
        $customers = $this->buildUnifiedCustomers();
        return $this->streamCustomersCsv($customers);
    }

    public function bulk(Request $request): RedirectResponse|StreamedResponse
    {
        $validated = $request->validate([
            'identifiers' => ['required', 'array', 'min:1'],
            'identifiers.*' => ['string', 'max:60'],
            'bulk_action' => ['required', 'in:export_csv,activate,suspend,delete'],
        ]);

        $identifiers = array_values(array_unique($validated['identifiers']));
        $action = $validated['bulk_action'];

        if ($action === 'export_csv') {
            $selected = $this->buildUnifiedCustomers()
                ->whereIn('identifier', $identifiers)
                ->values();

            return $this->streamCustomersCsv($selected, 'drymunch-selected-customers-' . now()->format('Y-m-d') . '.csv');
        }

        $userIds = collect($identifiers)
            ->filter(fn ($id) => str_starts_with($id, 'u-'))
            ->map(fn ($id) => (int) substr($id, 2))
            ->filter(fn ($id) => $id > 0)
            ->values()
            ->all();

        if (empty($userIds)) {
            return back()->with('error', 'Guest buyers have no account to activate, suspend, or delete (use Export CSV instead).');
        }

        if ($action === 'delete') {
            $count = User::where('role', 'customer')->whereIn('id', $userIds)->delete();

            return back()->with('success', "Deleted {$count} registered customer account(s).");
        }

        $active = $action === 'activate';
        $count = User::where('role', 'customer')->whereIn('id', $userIds)->update(['is_active' => $active]);

        return back()->with('success', "Updated {$count} registered customer account(s).");
    }

    private function streamCustomersCsv(Collection $customers, ?string $filename = null): StreamedResponse
    {
        $filename = $filename ?: ('drymunch-customers-' . now()->format('Y-m-d') . '.csv');

        return response()->streamDownload(function () use ($customers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Name', 'Account Type', 'Phone', 'Email', 'Street Address', 'Thana', 'Post Code', 'District', 'Total Orders', 'Lifetime Spend (BDT)', 'Last Order']);

            foreach ($customers as $c) {
                fputcsv($handle, [
                    HtmlSanitizer::neutralizeCsvCell($c['name']),
                    $c['is_registered'] ? 'Registered' : 'Guest Buyer',
                    HtmlSanitizer::neutralizeCsvCell($c['phone']),
                    HtmlSanitizer::neutralizeCsvCell($c['email']),
                    HtmlSanitizer::neutralizeCsvCell($c['street']),
                    HtmlSanitizer::neutralizeCsvCell($c['thana']),
                    HtmlSanitizer::neutralizeCsvCell($c['post_code']),
                    HtmlSanitizer::neutralizeCsvCell($c['district']),
                    $c['orders_count'],
                    $c['total_spent_bdt'],
                    $c['last_order_at'] ? $c['last_order_at']->toDateTimeString() : '',
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function buildUnifiedCustomers(): Collection
    {
        $users = User::with('addresses')->where('role', 'customer')->orderByDesc('id')->get();
        $orders = Order::orderByDesc('id')->get();

        $map = [];
        $phoneToKey = [];

        foreach ($users as $user) {
            $key = "u-{$user->id}";
            $defaultAddr = $user->addresses->sortByDesc('is_default')->first();
            $pKey = $this->phoneKey((string) $user->phone);
            if ($pKey !== '') {
                $phoneToKey[$pKey] = $key;
            }

            $map[$key] = [
                'identifier' => $key,
                'user_id' => $user->id,
                'is_registered' => true,
                'is_active' => (bool) $user->is_active,
                'name' => $user->name,
                'phone' => $user->phone ?: '',
                'email' => $user->email ?: '',
                'street' => $defaultAddr?->street ?: '',
                'thana' => $defaultAddr?->thana ?: '',
                'post_code' => $defaultAddr?->post_code ?: '',
                'district' => $defaultAddr?->district ?: '',
                'orders_count' => 0,
                'total_spent_bdt' => 0,
                'last_order_at' => null,
                'joined_at' => $user->created_at,
            ];
        }

        foreach ($orders as $order) {
            $pKey = $this->phoneKey((string) $order->customer_phone);
            $targetKey = null;

            if ($order->user_id && isset($map["u-{$order->user_id}"])) {
                $targetKey = "u-{$order->user_id}";
            } elseif ($pKey !== '' && isset($phoneToKey[$pKey])) {
                $targetKey = $phoneToKey[$pKey];
            } else {
                $guestDigits = $pKey !== '' ? $pKey : md5((string) $order->customer_phone . $order->id);
                $targetKey = "p-{$guestDigits}";
                if ($pKey !== '') {
                    $phoneToKey[$pKey] = $targetKey;
                }
            }

            if (!isset($map[$targetKey])) {
                $map[$targetKey] = [
                    'identifier' => $targetKey,
                    'user_id' => null,
                    'is_registered' => false,
                    'is_active' => true,
                    'name' => trim("{$order->customer_first_name} {$order->customer_last_name}") ?: 'Guest Buyer',
                    'phone' => $order->customer_phone ?: '',
                    'email' => $order->customer_email ?: '',
                    'street' => $order->shipping_street ?: '',
                    'thana' => $order->shipping_thana ?: '',
                    'post_code' => $order->shipping_post_code ?: '',
                    'district' => $order->shipping_district ?: '',
                    'orders_count' => 0,
                    'total_spent_bdt' => 0,
                    'last_order_at' => null,
                    'joined_at' => $order->created_at,
                ];
            } else {
                if ($map[$targetKey]['street'] === '' && $order->shipping_street) {
                    $map[$targetKey]['street'] = $order->shipping_street;
                    $map[$targetKey]['thana'] = $order->shipping_thana ?: '';
                    $map[$targetKey]['post_code'] = $order->shipping_post_code ?: '';
                    $map[$targetKey]['district'] = $order->shipping_district ?: '';
                }
                if ($map[$targetKey]['phone'] === '' && $order->customer_phone) {
                    $map[$targetKey]['phone'] = $order->customer_phone;
                }
            }

            $map[$targetKey]['orders_count']++;
            if ($order->order_status !== 'cancelled') {
                $map[$targetKey]['total_spent_bdt'] += (int) $order->total_payable_bdt;
            }
            if (!$map[$targetKey]['last_order_at'] || ($order->created_at && $order->created_at->gt($map[$targetKey]['last_order_at']))) {
                $map[$targetKey]['last_order_at'] = $order->created_at;
            }
        }

        return collect(array_values($map))
            ->sortByDesc(fn ($c) => [$c['total_spent_bdt'], $c['orders_count'], $c['joined_at']?->timestamp ?? 0])
            ->values();
    }

    private function phoneKey(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);
        if (!$digits) {
            return '';
        }

        return strlen($digits) > 10 ? substr($digits, -10) : $digits;
    }
}
