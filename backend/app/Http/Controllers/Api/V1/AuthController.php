<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\Cart;
use App\Models\User;
use App\Services\PhoneNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:160', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:25'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $normalizedPhone = null;
        if (!empty($validated['phone'])) {
            $normalizedPhone = PhoneNormalizer::normalize($validated['phone']);
            if (!PhoneNormalizer::isValidBangladeshMobile($normalizedPhone)) {
                throw ValidationException::withMessages([
                    'phone' => ['Please enter a valid Bangladeshi mobile number.'],
                ]);
            }
        }

        $user = User::create([
            'name' => trim($validated['full_name']),
            'email' => strtolower(trim($validated['email'])),
            'phone' => $normalizedPhone,
            'password' => $validated['password'],
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->mergeGuestCart($user, $request->header('X-Cart-Session'));

        $token = $user->createToken('web-session')->plainTextToken;

        return response()->json([
            'message' => 'Account created successfully.',
            'token' => $token,
            'user' => $this->formatUser($user),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', strtolower(trim($validated['email'])))->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid email or password.'],
            ]);
        }

        if (!$user->is_active) {
            return response()->json([
                'message' => 'Your account is currently disabled. Please contact support.',
            ], 403);
        }

        $this->mergeGuestCart($user, $request->header('X-Cart-Session'));

        $token = $user->createToken('web-session')->plainTextToken;

        return response()->json([
            'message' => 'Signed in successfully.',
            'token' => $token,
            'user' => $this->formatUser($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Signed out successfully.',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'user' => $this->formatUser($user),
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'full_name' => ['sometimes', 'required', 'string', 'min:2', 'max:120'],
            'phone' => ['nullable', 'string', 'max:25'],
        ]);

        if (array_key_exists('phone', $validated)) {
            if ($validated['phone']) {
                $normalized = PhoneNormalizer::normalize($validated['phone']);
                if (!PhoneNormalizer::isValidBangladeshMobile($normalized)) {
                    throw ValidationException::withMessages([
                        'phone' => ['Please enter a valid Bangladeshi mobile number.'],
                    ]);
                }
                $user->phone = $normalized;
            } else {
                $user->phone = null;
            }
        }

        if (isset($validated['full_name'])) {
            $user->name = trim($validated['full_name']);
        }

        $user->save();

        return response()->json([
            'message' => 'Profile updated.',
            'user' => $this->formatUser($user),
        ]);
    }

    public function addresses(Request $request): JsonResponse
    {
        return response()->json([
            'addresses' => $request->user()->addresses()->orderByDesc('is_default')->get(),
        ]);
    }

    public function storeAddress(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'label' => ['nullable', 'string', 'max:60'],
            'street' => ['required', 'string', 'max:500'],
            'district' => ['required', 'string', 'max:100'],
            'thana' => ['required', 'string', 'max:100'],
            'post_office' => ['nullable', 'string', 'max:100'],
            'post_code' => ['required', 'string', 'max:20'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();

        $address = DB::transaction(function () use ($user, $validated) {
            if (!empty($validated['is_default'])) {
                $user->addresses()->update(['is_default' => false]);
            }

            return $user->addresses()->create($validated);
        });

        return response()->json([
            'message' => 'Address saved.',
            'address' => $address,
        ], 201);
    }

    public function deleteAddress(Request $request, int $id): JsonResponse
    {
        $address = $request->user()->addresses()->findOrFail($id);
        $address->delete();

        return response()->json(['message' => 'Address deleted.']);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if ($user) {
            $token = Password::createToken($user);
            if (app()->environment(['local', 'testing'])) {
                Log::info('[DryMunch Password Reset]', [
                    'email' => $email,
                    'reset_token' => $token,
                ]);
            } else {
                Log::info('[DryMunch Password Reset Requested]', ['email' => $email]);
            }
        }

        return response()->json([
            'message' => 'If an account exists for this email, password reset instructions have been sent.',
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $status = Password::reset(
            [
                'email' => strtolower(trim($validated['email'])),
                'password' => $validated['password'],
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $validated['token'],
            ],
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
                $user->tokens()->delete();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => [__($status)],
            ]);
        }

        return response()->json([
            'message' => 'Password has been reset successfully.',
        ]);
    }

    private function formatUser(User $user): array
    {
        $user->loadMissing([
            'addresses' => fn ($q) => $q->orderByDesc('is_default'),
            'wishlists.product:id,slug',
        ]);

        $defaultAddress = $user->addresses->first();

        return [
            'id' => $user->id,
            'full_name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
            'default_address' => $defaultAddress,
            'wishlist_slugs' => $user->wishlists
                ->map(fn ($w) => $w->product?->slug)
                ->filter()
                ->values()
                ->all(),
        ];
    }

    private function mergeGuestCart(User $user, ?string $sessionToken): void
    {
        if (!$sessionToken) {
            return;
        }

        $guestCart = Cart::with('items')
            ->whereNull('user_id')
            ->where('session_token', $sessionToken)
            ->first();

        if (!$guestCart || $guestCart->items->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($user, $guestCart) {
            $userCart = Cart::firstOrCreate(
                ['user_id' => $user->id],
                ['delivery_zone' => $guestCart->delivery_zone ?: 'dhaka']
            );

            foreach ($guestCart->items as $guestItem) {
                $variant = \App\Models\ProductVariant::find($guestItem->product_variant_id);
                if (!$variant || !$variant->is_active || $variant->stock_qty <= 0) {
                    continue;
                }

                $existing = $userCart->items()
                    ->where('product_variant_id', $guestItem->product_variant_id)
                    ->first();

                $maxQty = min(50, (int) $variant->stock_qty);
                if ($existing) {
                    $newQty = min($maxQty, (int) $existing->quantity + (int) $guestItem->quantity);
                    $existing->update(['quantity' => max(1, $newQty)]);
                } else {
                    $userCart->items()->create([
                        'product_variant_id' => $guestItem->product_variant_id,
                        'quantity' => max(1, min($maxQty, (int) $guestItem->quantity)),
                    ]);
                }
            }

            if (!$userCart->voucher_code && $guestCart->voucher_code) {
                $userCart->voucher_code = $guestCart->voucher_code;
                $userCart->save();
            }

            $guestCart->delete();
        });
    }
}
