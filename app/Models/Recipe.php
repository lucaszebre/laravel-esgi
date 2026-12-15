<?php

namespace App\Models;

use App\Enums\Difficulty;
use Database\Factories\RecipeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'category_id', 'title', 'description', 'instructions',
    'servings', 'prep_minutes', 'difficulty', 'image_path',
])]
class Recipe extends Model
{
    /** @use HasFactory<RecipeFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'difficulty' => Difficulty::class,
            'servings' => 'integer',
            'prep_minutes' => 'integer',
        ];
    }

    /** Author of the recipe. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Ingredients with ->pivot->quantity and ->pivot->unit (Unit enum). */
    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class)
            ->using(IngredientRecipe::class)
            ->withPivot(['quantity', 'unit'])
            ->withTimestamps();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function mealPlans(): HasMany
    {
        return $this->hasMany(MealPlan::class);
    }

    /** Users who saved this recipe as a favorite. */
    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }

    /**
     * Public URL of the uploaded image, or null. Files live in storage/app/public and are
     * served through the public/storage symlink (`php artisan storage:link`).
     * asset() follows the current host/port, unlike Storage::url() which uses APP_URL.
     */
    public function imageUrl(): ?string
    {
        return $this->image_path ? asset('storage/'.$this->image_path) : null;
    }

    /**
     * Local scope shared by the website (/recipes) and the API (/api/recipes):
     * Recipe::filter(['search' => 'pasta', 'category' => 2, 'quick' => true]).
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where('title', 'like', "%{$search}%"))
            ->when($filters['category'] ?? null, fn (Builder $query, $categoryId) => $query->where('category_id', $categoryId))
            ->when($filters['quick'] ?? false, fn (Builder $query) => $query->quick());
    }

    /** Local scope: Recipe::quick()->get() => recipes ready in $minutes or less. */
    public function scopeQuick(Builder $query, int $minutes = 30): void
    {
        $query->where('prep_minutes', '<=', $minutes);
    }
}
