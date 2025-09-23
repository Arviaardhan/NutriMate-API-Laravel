<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\FoodLog;
use App\Models\ActivityLog;
use Carbon\Carbon;

class HistoryController extends Controller
{
    // GET /history  -> semua history user login
    public function index(Request $request)
    {
        $user = User::where('api_token', $request->bearerToken())->first();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        // ambil semua tanggal unik (kecuali hari ini)
        $dates = FoodLog::where('user_id', $user->id)->pluck('created_at')
            ->merge(ActivityLog::where('user_id', $user->id)->pluck('created_at'))
            ->map(fn($d) => Carbon::parse($d)->toDateString())
            ->unique()
            ->filter(fn($d) => $d !== Carbon::today()->toDateString())
            ->sortDesc(); // paling baru dulu

        $history = [];
        $counter = 1;
        foreach ($dates as $date) {
            $history[] = $this->buildHistoryItem($user, $date, $counter++);
        }

        return response()->json(['history' => $history]);
    }

    // GET /history/{id} -> 1 item berdasarkan id urut
    public function show(Request $request, $id)
    {
        $user = User::where('api_token', $request->bearerToken())->first();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        // dapatkan tanggal ke-n sesuai urutan di index()
        $dates = FoodLog::where('user_id', $user->id)->pluck('created_at')
            ->merge(ActivityLog::where('user_id', $user->id)->pluck('created_at'))
            ->map(fn($d) => Carbon::parse($d)->toDateString())
            ->unique()
            ->filter(fn($d) => $d !== Carbon::today()->toDateString())
            ->sortDesc()
            ->values(); // ubah ke array berindeks 0,1,2...

        if (!isset($dates[$id - 1])) {
            return response()->json(['message' => 'History not found'], 404);
        }

        return response()->json(
            $this->buildHistoryItem($user, $dates[$id - 1], (int)$id)
        );
    }

    // helper: hitung kalori, makro, dll
    private function buildHistoryItem($user, $date, $id)
    {
        $foodLogs = FoodLog::where('user_id', $user->id)
            ->whereDate('created_at', $date)->get();
        $activityLogs = ActivityLog::where('user_id', $user->id)
            ->whereDate('created_at', $date)->get();

        // --- hitung target kalori dan makro ---
        $bmr = ($user->jenis_kelamin === 'male')
            ? (10 * $user->berat_badan) + (6.25 * $user->tinggi_badan) - (5 * $user->umur) + 5
            : (10 * $user->berat_badan) + (6.25 * $user->tinggi_badan) - (5 * $user->umur) - 161;

        $factor = $user->activity->factor ?? 1.2;
        $tdee = $bmr * $factor;

        $goalName = strtolower($user->goal->name ?? 'maintain');
        switch (true) {
            case str_contains($goalName, 'loss'):
                $targetCalories = $tdee - 500;
                $proteinPct = 0.30; $fatPct = 0.30; $carbPct = 0.40;
                break;
            case str_contains($goalName, 'gain'):
                $targetCalories = $tdee + 500;
                $proteinPct = 0.30; $fatPct = 0.20; $carbPct = 0.50;
                break;
            default:
                $targetCalories = $tdee;
                $proteinPct = 0.20; $fatPct = 0.30; $carbPct = 0.50;
        }

        $proteinTarget = round(($targetCalories * $proteinPct) / 4);
        $fatTarget     = round(($targetCalories * $fatPct) / 9);
        $carbTarget    = round(($targetCalories * $carbPct) / 4);

        $consumedCalories = $foodLogs->sum('calories');
        $burnedCalories   = $activityLogs->sum('calories_burned');
        $status = abs($consumedCalories - $burnedCalories - $targetCalories) <= 100
            ? 'Pas'
            : (($consumedCalories - $burnedCalories) < $targetCalories ? 'Kekurangan' : 'Kelebihan');

        return [
            'id'            => $id,
            'date'          => Carbon::parse($date)->translatedFormat('d F Y'),
            'totalCalories' => $consumedCalories,
            'targetCalories'=> round($targetCalories),
            'caloriesBurned'=> $burnedCalories,
            'status'        => $status,
            'macros' => [
                'protein' => $foodLogs->sum('protein'),
                'carbs'   => $foodLogs->sum('carbs'),
                'fat'     => $foodLogs->sum('fat'),
            ],
            'goal' => [
                'protein' => $proteinTarget,
                'carbs'   => $carbTarget,
                'fat'     => $fatTarget,
            ],
            'foodLog' => $foodLogs->map(fn($f) => [
                'name'     => $f->name,
                'calories' => $f->calories,
                'protein'  => $f->protein,
                'carbs'    => $f->carbs,
                'fat'      => $f->fat,
            ]),
            'activityLog' => $activityLogs->map(fn($a) => [
                'name'          => $a->name,
                'caloriesBurned'=> $a->calories_burned,
            ]),
        ];
    }
}
