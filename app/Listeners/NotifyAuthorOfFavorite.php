<?php

namespace App\Listeners;

use App\Events\RecipeFavorited;
use App\Notifications\RecipeFavoritedNotification;

class NotifyAuthorOfFavorite
{
    public function handle(RecipeFavorited $event): void
    {
        $author = $event->recipe->user;

        if ($author->is($event->user)) {
            return;
        }

        $author->notify(
            new RecipeFavoritedNotification($event->user, $event->recipe)
        );
    }
}
