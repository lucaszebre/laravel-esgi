<?php

namespace App\Http\Controllers;

use App\Services\ShoppingList;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShoppingListController extends Controller
{
    public function index(Request $request, ShoppingList $shoppingList): View
    {
        $validated = $request->validate([
            'week' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $weekStart = CarbonImmutable::parse(
            $validated['week'] ?? now()->toDateString()
        )->startOfWeek();

        $weekEnd = $weekStart->endOfWeek();

        $mealPlans = $request->user()
            ->mealPlans()
            ->with('recipe.ingredients')
            ->whereBetween('planned_for', [$weekStart, $weekEnd])
            ->get();

        $items = $shoppingList->generate($mealPlans);

        return view('shopping-list.index', [
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'items' => $items,
        ]);
    }
}
