<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\FirebaseConfigurationException;
use App\Exceptions\InvalidFirebaseIdentity;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\FirebaseTokenVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Kreait\Firebase\Exception\Auth\FailedToVerifyToken;

class FirebaseSessionController extends Controller
{
    public function store(Request $request, FirebaseTokenVerifier $tokenVerifier): JsonResponse
    {
        $validated = $request->validate([
            'idToken' => ['required', 'string', 'max:8192'],
        ]);

        try {
            $identity = $tokenVerifier->verify($validated['idToken']);
        } catch (FirebaseConfigurationException $exception) {
            report($exception);

            return response()->json([
                'message' => 'Google sign-in is not configured yet. Please contact the administrator.',
            ], 503);
        } catch (FailedToVerifyToken|InvalidFirebaseIdentity $exception) {
            report($exception);

            return response()->json([
                'message' => 'Google sign-in could not be verified. Please try again.',
            ], 401);
        }

        $user = User::updateOrCreate(
            ['firebase_uid' => $identity['uid']],
            [
                'name' => $identity['name'],
                'email' => $identity['email'],
                'photo_url' => $identity['photo_url'],
                'auth_provider' => $identity['provider'],
                'email_verified_at' => now(),
                'last_login_at' => now(),
            ]
        );

        Auth::guard('admin')->logout();
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return response()->json(['redirect' => route('home')]);
    }
}
