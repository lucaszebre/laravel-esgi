<?php

namespace App\Http\Controllers;

use App\Enums\MealType;
use App\Http\Requests\StoreMealPlanRequest;
use App\Models\MealPlan;
use App\Models\Recipe;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Gate;

class MealPlanController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'week' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $weekStart = CarbonImmutable::parse(
            $validated['week'] ?? now()->toDateString()
        )->startOfWeek();

        $weekEnd = $weekStart->endOfWeek();
        $isPastWeek = $weekStart->lessThan(now()->startOfWeek());

        $mealPlans = $request->user()
            ->mealPlans()
            ->with('recipe')
            ->whereBetween('planned_for', [
                $weekStart->toDateString(),
                $weekEnd->toDateString(),
            ])
            ->get();

        // Organize plans by day, then by meal type.
        $plansByDay = $mealPlans
            ->groupBy(fn (MealPlan $plan) => $plan->planned_for->toDateString())
            ->map(fn ($plans) => $plans->keyBy(
                fn (MealPlan $plan) => $plan->meal_type->value
            ));

        $days = collect(range(0, 6))->map(
            fn (int $offset) => $weekStart->addDays($offset)
        );

        return view('planner.index', [
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'days' => $days,
            'mealTypes' => MealType::cases(),
            'plansByDay' => $plansByDay,
            'recipes' => Recipe::orderBy('title')->get(),
            'isPastWeek' => $isPastWeek,
        ]);
    }

    public function store(StoreMealPlanRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $mealPlan = $user->mealPlans()
            ->whereDate('planned_for', $validated['planned_for'])
            ->where('meal_type', $validated['meal_type'])
            ->first();

        $data = [
            'recipe_id' => $validated['recipe_id'],
            'servings' => $validated['servings'],
        ];

        if ($mealPlan) {
            $mealPlan->update($data);
        } else {
            $user->mealPlans()->create([
                ...$data,
                'planned_for' => $validated['planned_for'],
                'meal_type' => $validated['meal_type'],
            ]);
        }

        $week = CarbonImmutable::parse(
            $validated['planned_for']
        )->startOfWeek()->toDateString();

        return redirect()
            ->route('planner.index', ['week' => $week])
            ->with('status', 'Your meal plan has been saved.');
    }

    public function destroy(MealPlan $mealPlan): RedirectResponse
    {
        Gate::authorize('delete', $mealPlan);

        $week = $mealPlan->planned_for
            ->startOfWeek()
            ->toDateString();

        $mealPlan->delete();

        return redirect()
            ->route('planner.index', ['week' => $week])
            ->with('status', 'Meal removed from your planner.');
    }
}
