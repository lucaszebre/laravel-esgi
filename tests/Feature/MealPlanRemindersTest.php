<?php

namespace Tests\Feature;

use App\Models\MealPlan;
use App\Models\User;
use App\Notifications\PlanYourWeekNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MealPlanRemindersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Tuesday, December 15, 2026.
        $this->travelTo(now()->setDate(2026, 12, 15)->setTime(10, 0));
    }

    public function test_users_with_a_meal_on_monday_are_not_notified(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        MealPlan::factory()->for($user)->create([
            'planned_for' => '2026-12-21',
        ]);

        $this->artisan('meal-plan:reminders')->assertSuccessful();

        Notification::assertNotSentTo(
            $user,
            PlanYourWeekNotification::class
        );
    }

    public function test_users_with_a_meal_on_sunday_are_not_notified(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        MealPlan::factory()->for($user)->create([
            'planned_for' => '2026-12-27',
        ]);

        $this->artisan('meal-plan:reminders')->assertSuccessful();

        Notification::assertNotSentTo(
            $user,
            PlanYourWeekNotification::class
        );
    }

    public function test_it_notifies_users_without_meal_plans_next_week(): void
    {
        Notification::fake();

        $userWithoutPlan = User::factory()->create();

        $userWithPlan = User::factory()->create();

        MealPlan::factory()->for($userWithPlan)->create([
            'planned_for' => '2026-12-22',
        ]);

        $this->artisan('meal-plan:reminders')
            ->assertSuccessful();

        Notification::assertSentTo(
            $userWithoutPlan,
            PlanYourWeekNotification::class
        );

        Notification::assertNotSentTo(
            $userWithPlan,
            PlanYourWeekNotification::class
        );
    }

    public function test_dry_run_does_not_send_notifications(): void
    {
        Notification::fake();

        User::factory()->count(3)->create();

        $this->artisan('meal-plan:reminders', ['--dry-run' => true])
            ->expectsOutputToContain('Dry run complete: 3 user(s) would be notified.')
            ->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_users_with_meal_plans_outside_next_week_are_not_excluded(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        MealPlan::factory()->for($user)->create([
            'planned_for' => '2026-12-14',
        ]);

        $this->artisan('meal-plan:reminders')
            ->assertSuccessful();

        Notification::assertSentTo(
            $user,
            PlanYourWeekNotification::class
        );
    }
}
