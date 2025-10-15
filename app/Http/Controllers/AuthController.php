<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // REGISTER
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|unique:users',
            'password' => 'required|string|min:6',
            'tanggal_lahir' => 'required|date',
            'berat_badan' => 'required|numeric',
            'tinggi_badan' => 'required|numeric',
            'jenis_kelamin' => 'required|in:male,female',
            'activity_id' => 'required|exists:activities,id',
            'goal_id' => 'required|exists:goals,id',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'tanggal_lahir' => $request->tanggal_lahir,
            'berat_badan' => $request->berat_badan,
            'tinggi_badan' => $request->tinggi_badan,
            'jenis_kelamin' => $request->jenis_kelamin,
            'activity_id' => $request->activity_id,
            'goal_id' => $request->goal_id,
            'api_token' => Str::random(60), // Generate API Token
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Registration successful',
            'data' => [
                'token' => $user->api_token,
                'user' => [
                    'userId' => $user->id,
                    'email' => $user->email,
                    'fullName' => $user->name,
                    'gender' => $user->jenis_kelamin === 'male' ? 1 : 2,
                    'dateOfBirth' => $user->tanggal_lahir,
                    'age' => $user->umur,
                    'activityId' => $user->activity_id,
                    'goalId' => $user->goal_id,
                    'weight' => $user->berat_badan,
                    'height' => $user->tinggi_badan,
                ],
            ],
        ], 201);
    }

    // LOGIN
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        // generate token baru setiap login
        $user->api_token = Str::random(60);
        $user->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Login successful',
            'data' => [
                'token' => $user->api_token,
                'user' => [
                    'userId' => $user->id,
                    'email' => $user->email,
                    'fullName' => $user->name,
                    'gender' => $user->jenis_kelamin === 'male' ? 1 : 2,
                    'dateOfBirth' => $user->tanggal_lahir,
                    'age' => $user->umur,           
                    'activityId' => $user->activity_id,
                    'goalId' => $user->goal_id,
                    'weight' => $user->berat_badan,
                    'height' => $user->tinggi_badan,
                ],
            ],
        ], 200);
    }

    // LOGOUT
    public function logout(Request $request)
    {
        $token = $request->bearerToken();
        if ($token) {
            $user = User::where('api_token', $token)->first();
            if ($user) {
                // Set token menjadi null
                $user->api_token = null;
                $user->save();
            }
        }

        return response()->json(['message' => 'Logged out']);
    }
}
