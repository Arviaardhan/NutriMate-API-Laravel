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

        // 2. Hitung BMR
        $bmr = ($user->jenis_kelamin === 'male')
            ? (10 * $user->berat_badan) + (6.25 * $user->tinggi_badan) - (5 * $user->umur) + 5
            : (10 * $user->berat_badan) + (6.25 * $user->tinggi_badan) - (5 * $user->umur) - 161;

        // 3. TDEE (dengan faktor aktivitas)
        $factor = $user->activity->factor ?? 1.2; // fallback 1.2 jika null
        $tdee = $bmr * $factor;

        // 4. Target kalori & rasio makro sesuai goal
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

        // 5. Hitung target makronutrien (gram)
        $proteinTarget = round(($targetCalories * $proteinPct) / 4);
        $fatTarget = round(($targetCalories * $fatPct) / 9);
        $carbTarget = round(($targetCalories * $carbPct) / 4);

        // 6. Konsumsi dan pembakaran hari ini
        $today = Carbon::today();

        $foodLogs = FoodLog::where('user_id', $user->id)
            ->whereDate('created_at', $today)
            ->get();

        $activityLogs = ActivityLog::where('user_id', $user->id)
            ->whereDate('created_at', $today)
            ->get();

        $consumedCalories = $foodLogs->sum('calories');
        $consumedProtein = $foodLogs->sum('protein');
        $consumedCarbs = $foodLogs->sum('carbs');
        $consumedFat = $foodLogs->sum('fat');
        $burnedCalories = $activityLogs->sum('calories_burned');

        // 7. Greeting berdasarkan jam
        $hour = now()->format('H');
        $greeting = match (true) {
            $hour < 12 => 'Good Morning',
            $hour < 18 => 'Good Afternoon',
            default => 'Good Evening',
        };
        $greeting .= ', ' . $user->name;

        // 8. Response JSON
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
            'foodLog' => $foodLogs->map(fn($f) => [
                'name' => $f->name,
                'calories' => $f->calories,
                'protein' => $f->protein,
                'carbs' => $f->carbs,
                'fat' => $f->fat,
            ]),
            'activityLog' => $activityLogs->map(fn($a) => [
                'name' => $a->name,
                'caloriesBurned' => $a->calories_burned,
            ]),
        ]);
    }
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

    public function storeActivity(Request $request)
    {
        $user = User::where('api_token', $request->bearerToken())->first();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'name' => 'required|string',
            'caloriesBurned' => 'required|numeric',
        ]);

        $activity = ActivityLog::create([
            'user_id' => $user->id,
            'name' => $request->name,
            'calories_burned' => $request->caloriesBurned,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Activity added',
            'data' => $activity,
        ], 201);
    }
}
