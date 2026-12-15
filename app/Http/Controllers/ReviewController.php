<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Recipe;
use App\Models\Review;
use App\Notifications\NewReviewNotification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Shallow nested resource: POST /recipes/{recipe}/reviews, DELETE /reviews/{review}. */
class ReviewController extends Controller
{
    public function store(StoreReviewRequest $request, Recipe $recipe): RedirectResponse
    {
        $review = $recipe->reviews()->make($request->validated());
        $review->user()->associate($request->user());

        try {
            $review->save();
        } catch (UniqueConstraintViolationException) {
            // Double submit: both requests passed the after() check, the unique index stopped the second.
            throw ValidationException::withMessages(['rating' => __('You have already reviewed this recipe.')]);
        }

        $recipe->user->notify(new NewReviewNotification($review));

        return redirect()->to(route('recipes.show', $recipe).'#reviews')->with('status', __('Thanks for your review!'));
    }

    public function destroy(Review $review): RedirectResponse
    {
        Gate::authorize('delete', $review);

        $review->delete();

        return redirect()->to(route('recipes.show', $review->recipe_id).'#reviews')->with('status', __('Your review was deleted.'));
    }
}
