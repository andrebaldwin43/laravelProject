<?php

namespace App\Http\Controllers;

use App\Models\Dish;
use App\Models\Nutrition;
use Illuminate\Http\Request;

class DishController extends Controller
{
    public function create()
    {
        return view('dishes.create');
    }

    public function store(Request $request)
    {
        $rules = ['name' => 'required|string|max:255'];

        foreach (Dish::NUTRIENTS as $nutrient) {
            $rules[$nutrient] = ($nutrient === 'calories' ? 'required' : 'nullable')
                . '|integer|min:0|max:1000000';
        }

        $request->user()->dishes()->create($request->validate($rules));

        return redirect()->route('dashboard')->with('dish_success', 'Dish saved.');
    }

    public function addToDaily(Request $request)
    {
        $validated = $request->validate([
            'dish_id' => 'required|integer',
            'servings' => 'required|numeric|decimal:0,2|min:0.01|max:100',
        ]);

        $dish = $request->user()->dishes()->findOrFail($validated['dish_id']);
        $nutrition = ['user_id' => $request->user()->id];

        foreach (Dish::NUTRIENTS as $nutrient) {
            $value = $dish->{$nutrient};
            $nutrition[$nutrient] = $value === null ? null : (int) round($value * (float) $validated['servings']);
        }

        Nutrition::create($nutrition);

        return redirect()->route('dashboard')->with('dish_success', "Dish added to today's nutrition.");
    }
}
