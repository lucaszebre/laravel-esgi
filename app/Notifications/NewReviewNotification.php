<?php

namespace App\Notifications;

use App\Models\Review;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent to a recipe's author when someone reviews it. */
class NewReviewNotification extends Notification
{
    public function __construct(public Review $review)
    {
    }

    /** @return array<int, string> */
    public function via(User $notifiable): array
    {
        return ['database', 'mail']; // mail goes to storage/logs/laravel.log in dev (MAIL_MAILER=log)
    }

    public function toMail(User $notifiable): MailMessage
    {
        $recipe = $this->review->recipe;

        return (new MailMessage)
            ->subject("New review on \"{$recipe->title}\"")
            ->greeting("Hi {$notifiable->name},")
            ->line("{$this->review->user->name} rated your recipe \"{$recipe->title}\" {$this->review->rating}/5.")
            ->when($this->review->comment, fn (MailMessage $mail) => $mail->line("\"{$this->review->comment}\""))
            ->action('See the review', route('recipes.show', $recipe).'#reviews');
    }

    /** Stored as JSON in the notifications table (database channel). */
    public function toArray(User $notifiable): array
    {
        return [
            'recipe_id' => $this->review->recipe_id,
            'recipe_title' => $this->review->recipe->title,
            'reviewer_name' => $this->review->user->name,
            'rating' => $this->review->rating,
        ];
    }
}
