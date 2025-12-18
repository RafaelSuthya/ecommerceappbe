<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class UserAuthController extends Controller
{
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6|confirmed',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        event(new Registered($user));

        // Fallback URL bertanda tangan untuk keperluan manual/dev
        $verificationUrl = URL::temporarySignedRoute(
            'api.user.verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->getKey(),
                'hash' => sha1($user->getEmailForVerification()),
            ]
        );

        return response()->json([
            'message' => 'Registration successful. Please check your email for verification link.',
            'verification_url' => $verificationUrl,
        ]);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json(['error' => 'User not found.'], 404);
        }

        $valid = false;
        try {
            $valid = Hash::check($request->password, $user->password);
        } catch (\RuntimeException $e) {
            // Fallback ke native password_verify agar mendukung bcrypt/argon2
            $valid = password_verify($request->password, $user->password);
        }

        if (!$valid) {
            // Coba verifikasi native jika sebelumnya gagal
            if (! password_verify($request->password, $user->password)) {
                return response()->json(['error' => 'Incorrect password.'], 401);
            }
        }

        if (!$user->hasVerifiedEmail()) {
            return response()->json(['error' => 'Email not verified.'], 403);
        }

        // Rehash ke driver aktif bila perlu
        if (Hash::needsRehash($user->password)) {
            $user->password = Hash::make($request->password);
            $user->save();
        }

        $token = $user->createToken('user-token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful.',
            'token' => $token,
            'user' => $user,
        ]);
    }

    public function verifyEmail(Request $request, $id, $hash)
    {
        $frontend = rtrim(env('FRONTEND_URL', 'http://127.0.0.1:3000'), '/');
        $user = User::findOrFail($id);

        if (!hash_equals((string) $hash, sha1($user->email))) {
            return redirect($frontend . '/login?verified=0');
        }

        if (!$user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        return redirect($frontend . '/login?verified=1');
    }

    public function resendVerification(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();
        if (! $user) {
            return response()->json(['error' => 'User not found.'], 404);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email already verified.']);
        }

        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            // Ignore mail errors in local dev, still return fallback URL below
        }

        $verificationUrl = URL::temporarySignedRoute(
            'api.user.verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->getKey(),
                'hash' => sha1($user->getEmailForVerification()),
            ]
        );

        return response()->json([
            'message' => 'Verification email resent. Please check your inbox.',
            'verification_url' => $verificationUrl,
        ]);
    }

    // ===== Forgot & Reset Password (API) =====
    public function requestPasswordReset(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return response()->json(['error' => 'User not found.'], 404);
        }

        // Token sederhana untuk lingkungan dev (hash email + password saat ini)
        $hash = sha1($user->email . '|' . $user->password);
        $resetUrl = url('/api/user/password/reset/' . $user->id . '/' . $hash);

        try {
            Mail::raw("Reset your password: $resetUrl", function ($message) use ($user) {
                $message->to($user->email)->subject('Reset your password');
            });
        } catch (\Throwable $e) {
            // Abaikan error mail pada dev
        }

        return response()->json([
            'message' => 'Reset link sent.',
            'reset_url' => $resetUrl,
        ]);
    }

    public function validateResetLink(Request $request, $id, $hash)
    {
        $user = User::findOrFail($id);
        $expected = sha1($user->email . '|' . $user->password);
        if (!hash_equals($expected, (string) $hash)) {
            return response()->json(['error' => 'Invalid reset link.'], 403);
        }
        return response()->json(['message' => 'Reset link valid.']);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'id' => 'required|integer',
            'hash' => 'required|string',
            'password' => 'required|min:6|confirmed',
        ]);

        $user = User::findOrFail($request->id);
        $expected = sha1($user->email . '|' . $user->password);
        if (!hash_equals($expected, (string) $request->hash)) {
            return response()->json(['error' => 'Invalid or expired reset link.'], 403);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return response()->json(['message' => 'Password updated, you can login now.']);
    }
}