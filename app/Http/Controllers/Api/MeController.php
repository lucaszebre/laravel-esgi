<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MealPlanResource;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Endpoints about the token's owner (auth:sanctum). */
class MeController extends Controller
{
    /** GET /api/me */
    public function show(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /** GET /api/me/meal-plans?from=2026-12-14 (default: today), sorted by date */
    public function mealPlans(Request $request): AnonymousResourceCollection
    {
        $request->validate(['from' => ['nullable', 'date']]);

        $mealPlans = $request->user()->mealPlans()
            ->with(['recipe.category', 'recipe.user'])
            ->whereDate('planned_for', '>=', $request->date('from') ?? today()) // a Carbon date, whatever format was sent
            ->orderBy('planned_for')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return MealPlanResource::collection($mealPlans);
    }
}
