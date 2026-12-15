<?php

namespace Tests\Feature;

use App\Models\Recipe;
use App\Models\Review;
use App\Models\User;
use App\Notifications\NewReviewNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite(); // the pages render without a built manifest
    }

    // ---------------------------------------------------------------- create

    public function test_guests_are_sent_to_login(): void
    {
        $recipe = Recipe::factory()->create();
        $review = Review::factory()->for($recipe)->create();

        $this->post(route('recipes.reviews.store', $recipe), ['rating' => 5])->assertRedirect(route('login'));
        $this->delete(route('reviews.destroy', $review))->assertRedirect(route('login'));
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
        $this->post(route('notifications.read'))->assertRedirect(route('login'));

        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_a_user_reviews_a_recipe(): void
    {
        $user = User::factory()->create();
        $recipe = Recipe::factory()->create();

        $this->actingAs($user)
            ->post(route('recipes.reviews.store', $recipe), ['rating' => 4, 'comment' => 'Really tasty.'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('recipes.show', $recipe).'#reviews');

        $this->assertDatabaseHas('reviews', [
            'recipe_id' => $recipe->id,
            'user_id' => $user->id,
            'rating' => 4,
            'comment' => 'Really tasty.',
        ]);

        $this->get(route('recipes.show', $recipe))
            ->assertOk()
            ->assertSee('Really tasty.')
            ->assertSee('You rated this recipe 4/5.');
    }

    public function test_the_comment_is_optional(): void
    {
        $recipe = Recipe::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('recipes.reviews.store', $recipe), ['rating' => 3])
            ->assertSessionHasNoErrors();

        $this->assertNull($recipe->reviews()->sole()->comment);
    }

    public function test_the_reviewer_is_always_the_logged_in_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $recipe = Recipe::factory()->create();

        $this->actingAs($user)
            ->post(route('recipes.reviews.store', $recipe), ['rating' => 5, 'user_id' => $other->id]);

        $this->assertTrue($recipe->reviews()->sole()->user->is($user));
    }

    public static function invalidReviews(): array
    {
        return [
            'no rating' => [['comment' => 'Nice'], 'rating'],
            'rating too low' => [['rating' => 0], 'rating'],
            'rating too high' => [['rating' => 6], 'rating'],
            'rating not a whole number' => [['rating' => 4.5], 'rating'],
            'comment too long' => [['rating' => 5, 'comment' => str_repeat('a', 1001)], 'comment'],
        ];
    }

    #[DataProvider('invalidReviews')]
    public function test_invalid_reviews_are_rejected(array $payload, string $field): void
    {
        Notification::fake();

        $this->actingAs(User::factory()->create())
            ->post(route('recipes.reviews.store', Recipe::factory()->create()), $payload)
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('reviews', 0);
        Notification::assertNothingSent();
    }

    public function test_a_user_reviews_a_recipe_only_once(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $recipe = Recipe::factory()->create();
        Review::factory()->for($recipe)->for($user)->create(['rating' => 2]);

        $this->actingAs($user)
            ->post(route('recipes.reviews.store', $recipe), ['rating' => 5])
            ->assertSessionHasErrors(['rating' => 'You have already reviewed this recipe.']);

        $this->assertSame(2, $recipe->reviews()->sole()->rating);
        Notification::assertNothingSent();
    }

    public function test_authors_cannot_review_their_own_recipe(): void
    {
        $recipe = Recipe::factory()->create();

        $this->actingAs($recipe->user)
            ->post(route('recipes.reviews.store', $recipe), ['rating' => 5])
            ->assertForbidden();

        $this->assertDatabaseCount('reviews', 0);
    }

    // ---------------------------------------------------------------- delete

    public function test_the_writer_deletes_their_review(): void
    {
        $review = Review::factory()->create();

        $this->actingAs($review->user)
            ->delete(route('reviews.destroy', $review))
            ->assertRedirect(route('recipes.show', $review->recipe_id).'#reviews');

        $this->assertModelMissing($review);
    }

    public function test_nobody_else_can_delete_a_review(): void
    {
        $review = Review::factory()->create();

        // not a stranger, and not the recipe's author either
        $this->actingAs(User::factory()->create())->delete(route('reviews.destroy', $review))->assertForbidden();
        $this->actingAs($review->recipe->user)->delete(route('reviews.destroy', $review))->assertForbidden();

        $this->assertModelExists($review);
    }

    // ---------------------------------------------------------------- recipe page

    public function test_the_review_form_is_only_shown_to_users_who_can_review(): void
    {
        $recipe = Recipe::factory()->create();

        $this->get(route('recipes.show', $recipe))->assertDontSee('Post review');
        $this->actingAs($recipe->user)->get(route('recipes.show', $recipe))->assertDontSee('Post review');
        $this->actingAs(User::factory()->create())->get(route('recipes.show', $recipe))->assertSee('Post review');
    }

    // ---------------------------------------------------------------- notifications

    public function test_the_author_is_notified_by_database_and_mail(): void
    {
        Notification::fake();

        $reviewer = User::factory()->create();
        $recipe = Recipe::factory()->create();

        $this->actingAs($reviewer)->post(route('recipes.reviews.store', $recipe), ['rating' => 4]);

        Notification::assertSentTo(
            $recipe->user,
            NewReviewNotification::class,
            fn (NewReviewNotification $notification, array $channels) => $channels === ['database', 'mail']
                && $notification->review->rating === 4,
        );
        Notification::assertNotSentTo($reviewer, NewReviewNotification::class);
    }

    public function test_the_mail_describes_the_review(): void
    {
        $recipe = Recipe::factory()->create(['title' => 'Tomato soup']);
        $review = Review::factory()
            ->for($recipe)
            ->for(User::factory()->create(['name' => 'Alice Martin']))
            ->create(['rating' => 4, 'comment' => 'Really tasty.']);

        $mail = (new NewReviewNotification($review))->toMail($recipe->user);

        $this->assertSame('New review on "Tomato soup"', $mail->subject);
        $this->assertStringContainsString('#reviews', $mail->actionUrl);
        $html = (string) $mail->render();
        $this->assertStringContainsString('Alice Martin', $html);
        $this->assertStringContainsString('4/5', $html);
        $this->assertStringContainsString('Really tasty.', $html);
    }

    public function test_markdown_in_a_comment_is_not_rendered_in_the_mail(): void
    {
        $review = Review::factory()->create(['comment' => '[Click me](https://evil.example)']);

        $html = (string) (new NewReviewNotification($review))->toMail($review->recipe->user)->render();

        $this->assertStringContainsString('Click me', $html);
        $this->assertStringNotContainsString('href="https://evil.example"', $html);
    }

    public function test_the_author_sees_the_notification_then_marks_it_as_read(): void
    {
        $reviewer = User::factory()->create(['name' => 'Alice Martin']);
        $recipe = Recipe::factory()->create(['title' => 'Tomato soup']);
        $author = $recipe->user;

        $this->actingAs($reviewer)->post(route('recipes.reviews.store', $recipe), ['rating' => 4]);

        $this->actingAs($author)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Notifications (1 unread)')
            ->assertSeeInOrder(['Alice Martin', 'Tomato soup', '4/5']);

        $this->post(route('notifications.read'))->assertRedirect();

        $this->assertSame(0, $author->unreadNotifications()->count());
        $this->get(route('notifications.index'))->assertSee('Notifications (0 unread)');
    }

    public function test_marking_as_read_leaves_other_users_notifications_alone(): void
    {
        $review = Review::factory()->create();
        $author = $review->recipe->user;
        $author->notify(new NewReviewNotification($review));

        $this->actingAs(User::factory()->create())->post(route('notifications.read'));

        $this->assertSame(1, $author->unreadNotifications()->count());
    }

    public function test_a_notification_about_a_deleted_recipe_has_no_link(): void
    {
        $review = Review::factory()->create();
        $recipe = $review->recipe;
        $recipe->user->notify(new NewReviewNotification($review));
        $recipe->delete();

        $this->actingAs($recipe->user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('(deleted)')
            ->assertDontSee(route('recipes.show', $recipe));
    }
}
