<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ActivityModel;
use App\Models\GoalModel;

class ListController extends Controller
{
    public function activities()
    {
        // Ambil semua data activities (id & name saja)
        return response()->json(ActivityModel::orderBy('id','asc')->get());
    }

    public function goals()
    {
        // Ambil semua data goals (id & name saja)
        return response()->json(GoalModel::orderBy('id','asc')->get());
    }
}
