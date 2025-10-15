<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\FoodLog;
use App\Models\ActivityLog;
use Carbon\Carbon;

class HistoryController extends Controller
{
    /**
     * Mengambil daftar semua tanggal riwayat (history) yang sudah diarsipkan
     * (yaitu Activity atau Food log yang lebih dari 24 jam).
     * * Endpoint: GET /history
     */
    public function index(Request $request)
    {
        $user = User::where('api_token', $request->bearerToken())->first();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        // Ambil semua tanggal unik dari FoodLog dan ActivityLog yang sudah lebih dari 24 jam
        $dates = FoodLog::where('user_id', $user->id)->pluck('created_at')
        ->merge(ActivityLog::where('user_id', $user->id)->pluck('created_at'))
        ->unique()
        ->filter(fn($d) => Carbon::parse($d)->addDay()->lte(now())) // filter log yang sudah lebih dari 24 jam
        ->map(fn($d) => Carbon::parse($d)->toDateString()) // ubah ke format tanggal 
        ->unique()
        ->sortDesc()
        ->values();

        // Build list history berdasarkan tanggal
        $history = $dates->map(function ($date, $index) use ($user) {
            return $this->buildHistoryItem($user, $date, $index + 1);
        });
    
        return response()->json(['history' => $history]);
    }

    /**
     * Mengambil detail riwayat (history) berdasarkan ID (nomor urut).
     * ID tidak merujuk pada ID log, tetapi urutan hari dalam daftar riwayat.
     * * Endpoint: GET /history/{id}
     */
    public function show(Request $request, $id)
    {
        $user = User::where('api_token', $request->bearerToken())->first();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }
    
        $dates = FoodLog::where('user_id', $user->id)->pluck('created_at')
            ->merge(ActivityLog::where('user_id', $user->id)->pluck('created_at'))
            ->unique()
            ->filter(fn($d) => Carbon::parse($d)->addDay()->lte(now()))
            ->map(fn($d) => Carbon::parse($d)->toDateString())
            ->unique()
            ->sortDesc()
            ->values();
    
        // Mengecek apakah indeks $id valid
        if (!isset($dates[$id - 1])) {
            return response()->json(['message' => 'History not found'], 404);
        }
    
        // Ambil tanggal berdasarkan ID urut
        $date = $dates[$id - 1];
        $historyItem = $this->buildHistoryItem($user, $date, $id);
    
        return response()->json($historyItem);
    }

    /**
     * Helper function untuk mengumpulkan data log (makanan dan aktivitas) per hari.
     * Termasuk kalkulasi target kalori harian yang relevan pada hari itu.
     */
    private function buildHistoryItem($user, $date, $id)
    {
        $start = Carbon::parse($date)->startOfDay();
        $end   = $start->copy()->endOfDay();
    
        // Ambil semua log makanan dan aktivitas pada tanggal tersebut
        $foodLogs = FoodLog::where('user_id', $user->id)
            ->whereBetween('created_at', [$start, $end])
            ->where('created_at', '<=', now()->subDay())
            ->get();
    
        $activityLogs = ActivityLog::where('user_id', $user->id)
            ->whereBetween('created_at', [$start, $end])
            ->where('created_at', '<=', now()->subDay())
            ->get();

        // Hitung target kalori dan makro berdasarkan data user saat itu
        $bmr = ($user->jenis_kelamin === 'male')
            ? (10 * $user->berat_badan) + (6.25 * $user->tinggi_badan) - (5 * $user->umur) + 5
            : (10 * $user->berat_badan) + (6.25 * $user->tinggi_badan) - (5 * $user->umur) - 161;

        $factor = $user->activity->factor ?? 1.2;
        $tdee = $bmr * $factor;

        // Target kalori & rasio makro sesuai goal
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

        // Hitung total konsumsi & pembakaran hari itu
        $consumedCalories = $foodLogs->sum('calories');
        $burnedCalories   = $activityLogs->sum('calories_burned');

        // Tentukan status: Kekurangan, Kelebihan, atau Pas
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
