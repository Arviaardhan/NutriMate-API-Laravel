<?php

namespace App\Http\Controllers;

use App\Models\SmartMeal;
use App\Models\User;
use Illuminate\Http\Request;

class SmartMealController extends Controller
{
    public function index(Request $request)
    {
        $user = User::where('api_token', $request->bearerToken())->first();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $meals = SmartMeal::where('user_id', $user->id)
            ->get()
            ->map(fn($meal) => $this->formatMeal($meal));

        return response()->json($meals, 200);
    }

    // Get meal by ID
    public function show(Request $request, $id)
    {
        $user = User::where('api_token', $request->bearerToken())->first();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $meal = SmartMeal::where('id', $id)
            ->where('user_id', $user->id)
            ->first();

        if (!$meal) {
            return response()->json(['message' => 'Meal not found'], 404);
        }

        return response()->json($this->formatMeal($meal), 200);
    }

    public function storeMeal(Request $request)
    {
        $user = User::where('api_token', $request->bearerToken())->first();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $validated = $request->validate([
            'recipe_name' => 'required|string',
            'main_ingredients' => 'required|array',
            'additional_ingredients' => 'nullable|array',
            'instructions' => 'required|array',
            'nutrition' => 'required|array',
        ]);

        $validated['user_id'] = $user->id;

        $meal = SmartMeal::create($validated);
        $meal->refresh();
        return response()->json($this->formatMeal($meal), 201);
    }

    public function updateMeal(Request $request, $idMeal)
    {
        $user = User::where('api_token', $request->bearerToken())->first();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $meal = SmartMeal::where('id', $idMeal)
            ->where('user_id', $user->id)
            ->first();

        if (!$meal) {
            return response()->json(['message' => 'Meal not found'], 404);
        }

        $validated = $request->validate([
            'recipe_name' => 'sometimes|string',
            'main_ingredients' => 'sometimes|array',
            'additional_ingredients' => 'nullable|array',
            'instructions' => 'sometimes|array',
            'nutrition' => 'sometimes|array',
        ]);

        $meal->update($validated);
        return response()->json($this->formatMeal($meal), 200);
    }

    public function destroyMeal(Request $request, $idMeal)
    {
        $user = User::where('api_token', $request->bearerToken())->first();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $smartMeal = SmartMeal::where('id', $idMeal)
            ->where('user_id', $user->id)
            ->first();
            
        if (!$smartMeal) {
            return response()->json(['message' => 'Meal not found'], 404);
        }

        $smartMeal->delete();
        return response()->json(['message' => 'Recipe deleted successfully'], 200);
    }

    private function formatMeal($meal)
    {
        return [
            'smart_meal_id' => $meal->id,
            'recipe_name' => $meal->recipe_name,
            'main_ingredients' => $meal->main_ingredients,
            'additional_ingredients' => $meal->additional_ingredients,
            'instructions' => $meal->instructions,
            'nutrition' => $meal->nutrition,
            'created_at' => $meal->created_at,
            'updated_at' => $meal->updated_at,
        ];
    }
}
