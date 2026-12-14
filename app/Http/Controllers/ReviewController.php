<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Recipe;
use App\Models\Review;
use App\Notifications\NewReviewNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** Shallow nested resource: POST /recipes/{recipe}/reviews, DELETE /reviews/{review}. */
class ReviewController extends Controller
{
    public function store(StoreReviewRequest $request, Recipe $recipe): RedirectResponse
    {
        $review = $recipe->reviews()->make($request->validated());
        $review->user()->associate($request->user());
        $review->save();

        $recipe->user->notify(new NewReviewNotification($review));

        return redirect()->to(route('recipes.show', $recipe).'#reviews')->with('status', 'Thanks for your review!');
    }

    public function destroy(Review $review): RedirectResponse
    {
        Gate::authorize('delete', $review);

        $review->delete();

        return redirect()->to(route('recipes.show', $review->recipe_id).'#reviews')->with('status', 'Your review was deleted.');
    }
}
