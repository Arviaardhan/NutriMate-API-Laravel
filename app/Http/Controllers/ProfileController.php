<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use App\Models\User;

class ProfileController extends Controller
{
    /**
     * Menampilkan detail profil pengguna yang sedang login.
     * Endpoint ini dilindungi oleh ApiTokenMiddleware.
     * * Endpoint: GET /profile
     */
    public function show(Request $request)
    {
        $user = User::where('api_token', $request->bearerToken())->first();

        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        return response()->json([
            'fullName' => $user->name,
            'email' => $user->email,
            'profilePicture' => $user->profile_picture
                ? asset('storage/' . $user->profile_picture) // URL publik otomatis sesuai APP_URL
                : asset('images/default.jpg'),
            'gender' => $user->jenis_kelamin === 'male' ? 'Male' : 'Female',
            'dateOfBirth' => $user->tanggal_lahir,
            'activity' => $user->activity->name ?? null,
            'goal' => $user->goal->name ?? null,
            'weight' => $user->berat_badan,
            'height' => $user->tinggi_badan,
        ]);
    }

    /**
     * Memperbarui informasi profil pengguna yang sedang login (kecuali foto dan password).
     * Endpoint: PUT /edit-profile
     */
    public function update(Request $request)
    {
        $user = User::where('api_token', $request->bearerToken())->first();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        // 'sometimes' digunakan agar field tidak wajib diisi dalam request
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email'         => 'sometimes|string|email|max:255|unique:users,email,' . $user->id,
            'tanggal_lahir' => 'sometimes|date',
            'berat_badan' => 'sometimes|numeric',
            'tinggi_badan' => 'sometimes|numeric',
            'jenis_kelamin' => 'sometimes|in:male,female',
            'activity_id' => 'sometimes|exists:activities,id',
            'goal_id' => 'sometimes|exists:goals,id',
        ]);

        $user->update($validated);

        return response()->json([
            'message' => 'Profile updated',
            'data' => $user->fresh()
        ]);
    }

    public function updatePhoto(Request $request)
    {
        $user = User::where('api_token', $request->bearerToken())->first();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'profile_picture' => 'required|image|mimes:jpg,jpeg,png|max:2048'
        ]);

        $path = $request->file('profile_picture')->store('profile_pictures', 'public');
        $user->profile_picture = $path;
        $user->save();

        return response()->json([
            'message' => 'Profile picture updated',
            'profilePicture' => $user->profile_picture
                ? asset('storage/' . $user->profile_picture)   // URL otomatis sesuai APP_URL
                : asset('images/default.jpg'),
        ]);
    }

    /**
     * Mengganti password pengguna setelah memverifikasi password lama.
     * * Endpoint: PUT /profile/change-password
     */
    public function updatePassword(Request $request)
    {
        $user = User::where('api_token', $request->bearerToken())->first();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'current_password' => 'required',
            'new_password' => ['required', Password::defaults()],
        ]);

        // Cek password lama
        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['message' => 'Current password is incorrect'], 422);
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return response()->json(['message' => 'Password updated']);
    }
}
