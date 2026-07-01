<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Models\Flat;
use App\Enums\RoleEnum;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    use ApiResponse;

    public function register(RegisterRequest $request)
    {
        $user = User::create([
            'society_id' => $request->society_id,
            'name' => $request->name,
            'email' => $request->email,
            'mobile' => $request->mobile,
            'password' => Hash::make($request->password),
            'role' => RoleEnum::RESIDENT->value,
            'flat_number' => $request->flat_number,
            'is_verified' => false, // Requires admin approval
        ]);

        $user->assignRole(RoleEnum::RESIDENT->value);

        return $this->success($user, 'Registration successful. Waiting for admin approval.', 201);
    }

    public function login(LoginRequest $request)
    {
        if (!Auth::attempt($request->only('email', 'password'))) {
            return $this->error('Invalid credentials', [], 401);
        }

        $user = Auth::user();
        
        // Wait till verified if resident
        // TEMPORARILY DISABLED FOR PROTOTYPING
        // if ($user->role === RoleEnum::RESIDENT->value && !$user->is_verified) {
        //     return $this->error('Your account is pending admin approval', [], 403);
        // }

        $token = $user->createToken('mobile-app')->plainTextToken;

        return $this->success([
            'user' => $user,
            'token' => $token,
        ], 'Login successful');
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return $this->success([], 'Logged out successfully');
    }

    public function updateFcmToken(Request $request)
    {
        $request->validate(['fcm_token' => 'required|string']);
        $request->user()->update(['fcm_token' => $request->fcm_token]);
        return $this->success([], 'FCM Token updated successfully');
    }

    public function me(Request $request)
    {
        $user = $request->user()->load('flat', 'society');
        return $this->success($user, 'User details');
    }

    public function google(Request $request)
    {
        // TODO: Validate Google ID Token using Google API client
        $request->validate(['google_id_token' => 'required|string']);

        // Mock verification
        return $this->error('Google login stub. Replace with actual Google Client verification in Phase 3.', [], 501);
    }
}