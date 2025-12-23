<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'phone' => 'required|string|unique:users,phone',
            'birthdate' => 'required|date|before:today', 
            'avatar' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048', // صورة شخصية (max 2MB)
            'id_image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048', // صورة الهوية
            'password' => 'required|string|min:8', // تأكيد الباسورد
            'role' => ['required', Rule::in(['owner', 'tenant'])], // فقط owner أو tenant (لا تسمح بـ admin)
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $avatarPath = $request->file('avatar')->store('avatars', 'public');
        $idImagePath = $request->file('id_image')->store('id_images', 'public');

        $user = User::create([
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'phone' => $request->phone,
            'birthdate' => $request->birthdate,
            'avatar' => $avatarPath,
            'id_image' => $idImagePath,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'approved' => false,
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Registration successful. Waiting for admin approval.',
            'user' => $user
        ], 201);
    }

    public function login(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('phone', $request->phone)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'phone' => [' Incorrect phone number or password'],
            ]);
        }

        if ($user->status !== 'approved') {
            throw ValidationException::withMessages([
                'phone' => ['Your account is not approved yet.'],
            ]);
        }

        $token = $user->createToken('mobile-app')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'token' => $token,
            'user' => $user,
        ]);
    }

    public function logout()
    {
        auth()->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logout successful']);
    }

}
