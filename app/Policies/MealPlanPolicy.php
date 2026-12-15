<?php

namespace App\Policies;

use App\Models\MealPlan;
use App\Models\User;

class MealPlanPolicy
{
    public function delete(User $user, MealPlan $mealPlan): bool
    {
        return $mealPlan->user_id === $user->id
            && $mealPlan->planned_for->startOfWeek()->greaterThanOrEqualTo(
                now()->startOfWeek()
            );
    }
}
