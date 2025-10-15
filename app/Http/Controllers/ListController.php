<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ActivityModel;
use App\Models\GoalModel;

class ListController extends Controller
{
    /**
     * Mengambil daftar lengkap Activity (tingkat aktivitas) yang tersedia.
     * Data ini digunakan saat pengguna register.
     * * Endpoint: GET /list/activity
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function activities()
    {
        // Ambil semua data activities (id & name saja)
        return response()->json(ActivityModel::orderBy('id','asc')->get());
    }

    /**
     * Mengambil daftar lengkap Goal (tujuan kebugaran) yang tersedia.
     * Data ini digunakan saat pengguna register.
     * * Endpoint: GET /list/goal
     *
     * @return \Illuminate\Http\JsonResponse
     */

    public function goals()
    {
        // Ambil semua data goals (id & name saja)
        return response()->json(GoalModel::orderBy('id','asc')->get());
    }
}
