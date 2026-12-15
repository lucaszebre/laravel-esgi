<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Soft-deleted recipes. The {recipe} routes use ->withTrashed() so route model
 * binding can find deleted recipes.
 */
class TrashController extends Controller
{
    public function index(): View
    {
        return view('admin.trash.index', [
            'recipes' => Recipe::onlyTrashed()->with('user')->latest('deleted_at')->paginate(10),
        ]);
    }

    public function restore(Recipe $recipe): RedirectResponse
    {
        abort_unless($recipe->trashed(), 404); // withTrashed() binding also finds live recipes

        $recipe->restore();

        return redirect()->route('admin.trash.index')->with('status', __('":title" was restored.', ['title' => $recipe->title]));
    }

    /** Permanently delete the recipe (its ingredients pivot rows and reviews cascade in the database). */
    public function destroy(Recipe $recipe): RedirectResponse
    {
        // Only recipes already in the trash: a stale tab must not erase a restored recipe.
        abort_unless($recipe->trashed(), 404);

        // Issue #11 moves this into a RecipeObserver (forceDeleted event).
        if ($recipe->image_path) {
            Storage::disk('public')->delete($recipe->image_path);
        }

        $recipe->forceDelete();

        return redirect()->route('admin.trash.index')->with('status', __('":title" was permanently deleted.', ['title' => $recipe->title]));
    }
}
