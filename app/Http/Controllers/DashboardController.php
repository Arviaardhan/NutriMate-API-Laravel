<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\FoodLog;
use App\Models\ActivityLog;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = User::where('api_token', $request->bearerToken())->first();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        // Hitung BMR
        $bmr = ($user->jenis_kelamin === 'male')
            ? (10 * $user->berat_badan) + (6.25 * $user->tinggi_badan) - (5 * $user->umur) + 5
            : (10 * $user->berat_badan) + (6.25 * $user->tinggi_badan) - (5 * $user->umur) - 161;

        // TDEE (dengan faktor aktivitas)
        $factor = $user->activity->factor ?? 1.2; // Fallback 1.2 (sedentary)
        $tdee = $bmr * $factor;

        // Target kalori & rasio makro sesuai goal
        $goalName = strtolower($user->goal->name ?? 'maintain');
        switch (true) {
            case str_contains($goalName, 'loss'):
                $targetCalories = $tdee - 500;
                $proteinPct = 0.30;
                $fatPct = 0.30;
                $carbPct = 0.40;
                break;
            case str_contains($goalName, 'gain'):
                $targetCalories = $tdee + 500;
                $proteinPct = 0.30;
                $fatPct = 0.20;
                $carbPct = 0.50;
                break;
            default: // maintain
                $targetCalories = $tdee;
                $proteinPct = 0.20;
                $fatPct = 0.30;
                $carbPct = 0.50;
        }

        // Hitung target makronutrien (gram)
        $proteinTarget = round(($targetCalories * $proteinPct) / 4);
        $fatTarget = round(($targetCalories * $fatPct) / 9);
        $carbTarget = round(($targetCalories * $carbPct) / 4);

        // Konsumsi dan pembakaran hari ini
        $since = now()->subDay();
        
        $foodLogs = FoodLog::where('user_id', $user->id)
            ->where('created_at', '>=', $since)
            ->get();

        $activityLogs = ActivityLog::where('user_id', $user->id)
            ->where('created_at', '>=', $since)
            ->get();

        $consumedCalories = $foodLogs->sum('calories');
        $consumedProtein = $foodLogs->sum('protein');
        $consumedCarbs = $foodLogs->sum('carbs');
        $consumedFat = $foodLogs->sum('fat');
        $burnedCalories = $activityLogs->sum('calories_burned');

        // Greeting berdasarkan jam
        $hour = now()->format('H');
        $greeting = match (true) {
            $hour < 12 => 'Selamat Pagi',
            $hour < 18 => 'Selamat Siang',
            default => 'Selamat Malam',
        };
        $greeting .= ', ' . $user->name;

        // Response JSON
        return response()->json([
            'greeting' => $greeting,
            'calories' => [
                'target' => round($targetCalories),
                'consumed' => $consumedCalories,
                'burned' => $burnedCalories,
            ],
            'macronutrients' => [
                'protein' => [
                    'target' => $proteinTarget,
                    'consumed' => $consumedProtein,
                ],
                'carbs' => [
                    'target' => $carbTarget,
                    'consumed' => $consumedCarbs,
                ],
                'fat' => [
                    'target' => $fatTarget,
                    'consumed' => $consumedFat,
                ],
            ],
            'foodLog' => $foodLogs,
            'activityLog' => $activityLogs,
        ]);
    }

    // --- Food Log CRUD ---

    /**
     * Menyimpan Food Log harian (makanan yang dikonsumsi) oleh pengguna.
     * * Endpoint: POST /dashboard/food
     */

    public function storeFood(Request $request)
    {
        $user = User::where('api_token', $request->bearerToken())->first();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'name' => 'required|string',
            'calories' => 'required|numeric',
            'protein' => 'nullable|numeric',
            'carbs' => 'nullable|numeric',
            'fat' => 'nullable|numeric',
        ]);

        $food = FoodLog::create([
            'user_id' => $user->id,
            'name' => $request->name,
            'calories' => $request->calories,
            'protein' => $request->protein ?? 0,
            'carbs' => $request->carbs ?? 0,
            'fat' => $request->fat ?? 0,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Food added',
            'data' => $food,
        ], 201);
    }

    public function updateFood(Request $request, $idFood)
    {
        $user = User::where('api_token', $request->bearerToken())->first();
        if (!$user)
            return response()->json(['message' => 'Unauthenticated'], 401);

        $food = FoodLog::where('user_id', $user->id)->find($idFood);
        if (!$food) {
            return response()->json([
                'status' => 'error',
                'message' => 'Food with given ID not found'
            ], 404);
        }

        $food->update($request->only(['name', 'calories', 'protein', 'carbs', 'fat']));

        return response()->json(['status' => 'success', 'message' => 'Food updated', 'data' => $food]);
    }

    public function deleteFood(Request $request, $idFood)
    {
        $user = User::where('api_token', $request->bearerToken())->first();
        if (!$user)
            return response()->json(['message' => 'Unauthenticated'], 401);

        $food = FoodLog::where('user_id', $user->id)->find($idFood);
        if (!$food) {
            return response()->json([
                'status' => 'error',
                'message' => 'Food with given ID not found'
            ], 404);
        }

        $food->delete();

        return response()->json(['status' => 'success', 'message' => 'Food deleted']);
    }

    // --- Activity Log CRUD ---

    /**
     * Menyimpan Activity Log harian (aktivitas yang dilakukan) oleh pengguna.
     * * Endpoint: POST /dashboard/activity
     */

    public function storeActivity(Request $request)
    {
        $user = User::where('api_token', $request->bearerToken())->first();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'name' => 'required|string',
            'calories_burned' => 'required|numeric',
        ]);

        $activity = ActivityLog::create([
            'user_id' => $user->id,
            'name' => $request->name,
            'calories_burned' => $request->calories_burned,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Activity added',
            'data' => $activity,
        ], 201);
    }

    public function updateActivity(Request $request, $idActivity)
    {
        $user = User::where('api_token', $request->bearerToken())->first();
        if (!$user)
            return response()->json(['message' => 'Unauthenticated'], 401);

        $activity = ActivityLog::where('user_id', $user->id)->find($idActivity);
        if (!$activity) {
            return response()->json([
                'status' => 'error',
                'message' => 'Activity with given ID not found'
            ], 404);
        }

        $activity->update($request->only(['name', 'calories_burned']));

        return response()->json(['status' => 'success', 'message' => 'Activity updated', 'data' => $activity]);
    }

    public function deleteActivity(Request $request, $idActivity)
    {
        $user = User::where('api_token', $request->bearerToken())->first();
        if (!$user)
            return response()->json(['message' => 'Unauthenticated'], 401);

        $activity = ActivityLog::where('user_id', $user->id)->find($idActivity);
        if (!$activity) {
            return response()->json([
                'status' => 'error',
                'message' => 'Activity with given ID not found'
            ], 404);
        }

        $activity->delete();

        return response()->json(['status' => 'success', 'message' => 'Activity deleted']);
    }
}
