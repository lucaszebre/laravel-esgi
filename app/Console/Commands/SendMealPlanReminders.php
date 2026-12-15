<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\PlanYourWeekNotification;
use Illuminate\Console\Command;

class SendMealPlanReminders extends Command
{
    protected $signature = 'meal-plan:reminders {--dry-run : Display users without sending notifications}';

    protected $description = 'Send reminders to users who have not planned their meals for next week';

    public function handle(): int
    {
        // Calculate next week's Monday and Sunday.
        $weekStart = now()->startOfWeek()->addWeek();
        $weekEnd = $weekStart->copy()->endOfWeek();

        $this->info(
            'Checking meal plans from '
            . $weekStart->format('d/m/Y')
            . ' to '
            . $weekEnd->format('d/m/Y')
        );

        $dryRun = $this->option('dry-run');
        $count = 0;

        User::whereDoesntHave('mealPlans', function ($query) use ($weekStart, $weekEnd) {
            $query->whereBetween('planned_for', [
                $weekStart->toDateString(),
                $weekEnd->toDateString(),
            ]);
        })->chunkById(100, function ($users) use (
            $dryRun,
            $weekStart,
            $weekEnd,
            &$count
        ) {
            foreach ($users as $user) {
                $count++;

                if ($dryRun) {
                    $this->line("- {$user->name} ({$user->email})");
                    continue;
                }

                $user->notify(
                    new PlanYourWeekNotification($weekStart, $weekEnd)
                );

                $this->line("Reminder queued for {$user->email}");
            }
        });

        if ($dryRun) {
            $this->info("Dry run complete: {$count} user(s) would be notified.");
        } else {
            $this->info("Done: {$count} reminder(s) queued.");
        }

        return self::SUCCESS;
    }
}