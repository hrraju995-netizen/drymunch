<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminVoucherController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'vouchers' => Voucher::latest('id')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code', '')))]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:vouchers,code'],
            'description' => ['nullable', 'string', 'max:200'],
            'discount_type' => ['required', 'in:percent,fixed'],
            'discount_value' => [
                'required',
                'integer',
                'min:1',
                ...($request->input('discount_type') === 'percent' ? ['max:100'] : []),
            ],
            'min_order_bdt' => ['nullable', 'integer', 'min:0'],
            'max_discount_bdt' => ['nullable', 'integer', 'min:1'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['min_order_bdt'] = $validated['min_order_bdt'] ?? 0;

        $voucher = Voucher::create($validated);

        return response()->json([
            'message' => 'Voucher created.',
            'voucher' => $voucher,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $voucher = Voucher::findOrFail($id);

        $validated = $request->validate([
            'description' => ['nullable', 'string', 'max:200'],
            'discount_value' => ['sometimes', 'integer', 'min:1'],
            'min_order_bdt' => ['sometimes', 'integer', 'min:0'],
            'max_discount_bdt' => ['nullable', 'integer', 'min:1'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $voucher->update($validated);

        return response()->json([
            'message' => 'Voucher updated.',
            'voucher' => $voucher->fresh(),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        Voucher::findOrFail($id)->delete();

        return response()->json(['message' => 'Voucher deleted.']);
    }
}
