<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;

class AccountController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:32'],
            'password' => ['required', 'string', 'min:8'],
        ]);
        $phone = $this->normalizePhone($data['phone']);
        if ($phone === '') {
            return response()->json(['error' => 'Enter a valid Pakistan phone number.'], 422);
        }

        $firstName = trim($data['first_name']);
        $lastName = trim($data['last_name'] ?? '');
        $user = User::create([
            'name' => trim($firstName.' '.$lastName),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => Str::lower($data['email']),
            'phone' => $phone,
            'role' => 'customer',
            'active' => true,
            'password' => Hash::make($data['password']),
        ]);
        Auth::login($user, true);
        $request->session()->regenerate();

        return response()->json(['customer' => ['id' => $user->id, 'email' => $user->email]], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        if (! Auth::attempt([
            'email' => Str::lower($data['email']),
            'password' => $data['password'],
            'role' => 'customer',
            'active' => true,
        ], true)) {
            return response()->json(['error' => 'Email or password is incorrect.'], 401);
        }

        $user = Auth::user();
        if ($user->must_reset_password) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json(['error' => 'Reset your password before signing in.'], 403);
        }

        $request->session()->regenerate();

        return response()->json(['customer' => ['id' => $user->id, 'email' => $user->email]]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || $user->role !== 'customer' || ! $user->active) {
            return response()->json(['error' => 'Please sign in.'], 401);
        }

        $orders = DB::table('orders')->where(function ($query) use ($user) {
            $query->where('user_id', $user->id)->orWhere('email', $user->email);
        })->orderByDesc('id')->limit(500)->get([
            'id', 'order_number', 'email', 'total', 'status', 'tracking_number', 'created_at',
        ]);

        return response()->json([
            'customer' => [
                'id' => $user->id,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'phone' => $user->phone,
                'address' => $user->address,
                'city' => $user->city,
                'postal_code' => $user->postal_code,
                'created_at' => $user->created_at,
            ],
            'orders' => $orders,
        ]);
    }

    public function forgot(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $user = User::query()->where('email', Str::lower($data['email']))
            ->where('role', 'customer')->where('active', true)->first();

        if ($user) {
            $status = Password::broker()->sendResetLink(['email' => $user->email], function (User $user, string $token): string {
                $baseUrl = rtrim((string) config('diran.frontend_url', 'http://localhost:3000'), '/');
                $resetUrl = $baseUrl.'/account.html?token='.rawurlencode($token).'&email='.rawurlencode($user->email);
                $html = '<h2>Reset your Diran Naturals password</h2><p>This link expires in one hour.</p><p><a href="'.e($resetUrl).'">Reset password</a></p>';
                $outboxId = DB::table('email_outbox')->insertGetId([
                    'recipient' => $user->email,
                    'subject' => 'Reset your Diran Naturals password',
                    'html' => $html,
                    'event' => 'password-reset',
                    'status' => 'pending',
                    'attempts' => 0,
                    'last_error' => '',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                try {
                    $user->sendPasswordResetNotification($token);
                } catch (Throwable $exception) {
                    DB::table('email_outbox')->where('id', $outboxId)->update([
                        'status' => 'failed',
                        'attempts' => 1,
                        'last_error' => $exception->getMessage(),
                        'updated_at' => now(),
                    ]);
                    Log::error('Customer password reset email could not be sent.', [
                        'outbox_id' => $outboxId,
                        'exception' => $exception,
                    ]);
                    throw $exception;
                }

                DB::table('email_outbox')->where('id', $outboxId)->update([
                    'status' => 'sent',
                    'attempts' => 1,
                    'sent_at' => now(),
                    'updated_at' => now(),
                ]);

                return Password::RESET_LINK_SENT;
            });

            if ($status === Password::RESET_THROTTLED) {
                return response()->json(['message' => 'If that email exists, a reset link has been queued.']);
            }
        }

        return response()->json(['message' => 'If that email exists, a reset link has been queued.']);
    }

    public function reset(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8'],
        ]);
        $user = User::query()->where('email', Str::lower($data['email']))
            ->where('role', 'customer')->where('active', true)->first();
        if (! $user || ! Password::broker()->tokenExists($user, $data['token'])) {
            return response()->json(['error' => 'Reset link is invalid or expired.'], 422);
        }

        DB::transaction(function () use ($user, $data): void {
            $user->forceFill([
                'password' => Hash::make($data['password']),
                'must_reset_password' => false,
            ])->save();
            Password::broker()->deleteToken($user);
        });

        return response()->json(['message' => 'Password updated. You can now sign in.']);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['ok' => true]);
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (preg_match('/^03\d{9}$/', $digits)) {
            return '+92'.substr($digits, 1);
        }
        if (preg_match('/^923\d{9}$/', $digits)) {
            return '+'.$digits;
        }

        return '';
    }
}
