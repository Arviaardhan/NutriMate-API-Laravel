<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\FoodLog;
use App\Models\ActivityLog;
use Carbon\Carbon;

class HistoryController extends Controller
{
    public function show(Request $request)
    {
        $user = User::where('api_token', $request->bearerToken())->first();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        // Ambil semua tanggal yang punya food/activity log (kecuali hari ini)
        $dates = FoodLog::where('user_id', $user->id)
            ->pluck('created_at')
            ->merge(
                ActivityLog::where('user_id', $user->id)->pluck('created_at')
            )
            ->map(fn($d) => Carbon::parse($d)->toDateString())
            ->unique()
            ->filter(fn($d) => $d !== Carbon::today()->toDateString());

        $history = [];

        foreach ($dates as $date) {
            // ambil food dan activity per tanggal
            $foodLogs = FoodLog::where('user_id', $user->id)
                ->whereDate('created_at', $date)
                ->get();

            $activityLogs = ActivityLog::where('user_id', $user->id)
                ->whereDate('created_at', $date)
                ->get();

            // hitung target seperti di Dashboard
            $bmr = ($user->jenis_kelamin === 'male')
                ? (10 * $user->berat_badan) + (6.25 * $user->tinggi_badan) - (5 * $user->umur) + 5
                : (10 * $user->berat_badan) + (6.25 * $user->tinggi_badan) - (5 * $user->umur) - 161;

            $factor = $user->activity->factor ?? 1.2;
            $tdee = $bmr * $factor;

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
                default:
                    $targetCalories = $tdee;
                    $proteinPct = 0.20;
                    $fatPct = 0.30;
                    $carbPct = 0.50;
            }

            $proteinTarget = round(($targetCalories * $proteinPct) / 4);
            $fatTarget = round(($targetCalories * $fatPct) / 9);
            $carbTarget = round(($targetCalories * $carbPct) / 4);

            $consumedCalories = $foodLogs->sum('calories');
            $consumedProtein = $foodLogs->sum('protein');
            $consumedCarbs = $foodLogs->sum('carbs');
            $consumedFat = $foodLogs->sum('fat');
            $burnedCalories = $activityLogs->sum('calories_burned');

            $indicator = ($consumedCalories - $burnedCalories) < $targetCalories
                ? 'deficit' : 'surplus';

            $history[] = [
                'date' => $date,
                'indicator' => $indicator,
                'calories' => [
                    'consumed' => $consumedCalories,
                    'target' => round($targetCalories),
                ],
                'protein' => [
                    'consumed' => $consumedProtein,
                    'target' => $proteinTarget,
                ],
                'fat' => [
                    'consumed' => $consumedFat,
                    'target' => $fatTarget,
                ],
                'carbs' => [
                    'consumed' => $consumedCarbs,
                    'target' => $carbTarget,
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
            ];
        }

        return response()->json(['history' => $history]);
    }
}
