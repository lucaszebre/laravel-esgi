<?php

namespace App\Notifications;

use App\Models\Recipe;
use App\Models\User;
use Illuminate\Notifications\Notification;

class RecipeFavoritedNotification extends Notification
{
    public function __construct(
        public User $user,
        public Recipe $recipe,
    ) {}

    public function via(User $notifiable): array
    {
        return ['database'];
    }

    public function toArray(User $notifiable): array
    {
        return [
            'recipe_id' => $this->recipe->id,
            'recipe_title' => $this->recipe->title,
            'user_name' => $this->user->name,
            'message' => "{$this->user->name} added your recipe to their favorites.",
        ];
    }
}
