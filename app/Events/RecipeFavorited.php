<?php

namespace App\Events;

use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RecipeFavorited
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public User $user,
        public Recipe $recipe,
    ) {}
}
