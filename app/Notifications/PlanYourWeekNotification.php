<?php

namespace App\Notifications;

use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PlanYourWeekNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public CarbonInterface $weekStart,
        public CarbonInterface $weekEnd,
    ) {}

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Plan your meals for next week!')
            ->markdown('mail.notifications.plan-your-week', [
                'notifiable' => $notifiable,
                'weekStart' => $this->weekStart,
                'weekEnd' => $this->weekEnd,
            ]);
    }
}
