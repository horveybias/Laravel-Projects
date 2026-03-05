<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Exception;

class AuthController extends Controller
{
    /**
     * Register a new user
     */
    public function register(RegisterRequest $request)
    {
        try {
            $validated = $request->validated();

            // Check if user already exists
            $existingUser = User::where('email', $validated['email'])->first();
            if ($existingUser) {
                return response()->json([
                    'message' => 'Email already registered',
                    'error' => 'email_exists',
                ], 409);
            }

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);

            $token = $user->createToken('auth_token')->plainTextToken;

            Log::info('User registered successfully', ['user_id' => $user->id, 'email' => $user->email]);

            return response()->json([
                'message' => 'User registered successfully',
                'user' => $user,
                'token' => $token,
            ], 201);
        } catch (Exception $e) {
            Log::error('Registration error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'An error occurred during registration',
                'error' => 'registration_failed',
            ], 500);
        }
    }

    /**
     * Login user
     */
    public function login(LoginRequest $request)
    {
        try {
            $validated = $request->validated();

            $user = User::where('email', $validated['email'])->first();

            if (!$user) {
                Log::warning('Login attempt with non-existent email', ['email' => $validated['email']]);
                return response()->json([
                    'message' => 'The provided credentials are incorrect',
                    'error' => 'invalid_credentials',
                ], 401);
            }

            if (!Hash::check($validated['password'], $user->password)) {
                Log::warning('Login attempt with incorrect password', ['user_id' => $user->id, 'email' => $user->email]);
                return response()->json([
                    'message' => 'The provided credentials are incorrect',
                    'error' => 'invalid_credentials',
                ], 401);
            }

            $token = $user->createToken('auth_token')->plainTextToken;

            Log::info('User logged in successfully', ['user_id' => $user->id, 'email' => $user->email]);

            return response()->json([
                'message' => 'Login successful',
                'user' => $user,
                'token' => $token,
            ], 200);
        } catch (Exception $e) {
            Log::error('Login error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'An error occurred during login',
                'error' => 'login_failed',
            ], 500);
        }
    }

    /**
     * Logout user
     */
    public function logout(Request $request)
    {
        try {
            if (!$request->user()) {
                return response()->json([
                    'message' => 'User not authenticated',
                    'error' => 'unauthenticated',
                ], 401);
            }

            $request->user()->currentAccessToken()->delete();

            Log::info('User logged out successfully', ['user_id' => $request->user()->id]);

            return response()->json([
                'message' => 'Logged out successfully',
            ], 200);
        } catch (Exception $e) {
            Log::error('Logout error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'An error occurred during logout',
                'error' => 'logout_failed',
            ], 500);
        }
    }

    /**
     * Get authenticated user
     */
    public function me(Request $request)
    {
        try {
            if (!$request->user()) {
                return response()->json([
                    'message' => 'User not authenticated',
                    'error' => 'unauthenticated',
                ], 401);
            }

            return response()->json([
                'message' => 'User retrieved successfully',
                'user' => $request->user(),
            ], 200);
        } catch (Exception $e) {
            Log::error('Get user error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'An error occurred while retrieving user',
                'error' => 'fetch_user_failed',
            ], 500);
        }
    }

    /**
     * Revoke all tokens
     */
    public function revokeAllTokens(Request $request)
    {
        try {
            if (!$request->user()) {
                return response()->json([
                    'message' => 'User not authenticated',
                    'error' => 'unauthenticated',
                ], 401);
            }

            $revokedCount = $request->user()->tokens()->delete();

            Log::info('All tokens revoked', ['user_id' => $request->user()->id, 'count' => $revokedCount]);

            return response()->json([
                'message' => 'All tokens revoked successfully',
                'revoked_count' => $revokedCount,
            ], 200);
        } catch (Exception $e) {
            Log::error('Revoke tokens error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'An error occurred while revoking tokens',
                'error' => 'revoke_tokens_failed',
            ], 500);
        }
    }
}
