# RecipeBox: recipe sharing & meal planner

ESGI Laravel project (binôme: Lucas & Pauline).

Users share recipes, review and save their favorites, plan their meals for the week,
and get a **shopping list** generated from that week's meal plan.

## Screenshots

| Recipes: search and filters | Recipe page: ingredients, steps, reviews |
|---|---|
| ![Recipe list with the search and filter form](docs/screenshots/recipes.png) | ![Recipe page for Tomato basil pasta](docs/screenshots/recipe.png) |
| **Weekly meal planner** | **Shopping list** (site in French) |
| ![Meal planner with two meals planned](docs/screenshots/planner.png) | ![Shopping list in French, with 10 tomatoes added up from two recipes](docs/screenshots/shopping-list.png) |

## Setup

Requirements: PHP 8.3+, Composer, Node 20+. The database is SQLite (a single file, no server).

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite        # Windows: type nul > database\database.sqlite
php artisan migrate --seed
php artisan storage:link              # serves uploaded recipe photos
npm install && npm run build
php artisan serve                      # http://localhost:8000
```

Demo login: **demo@example.com** / **password**

Reset the database at any time: `php artisan migrate:fresh --seed`

<details>
<summary>No PHP installed? Use Docker instead</summary>

Prefix PHP and Composer commands with the official Composer image (it includes PHP and SQLite):

```sh
alias dphp='docker run --rm -it -u $(id -u):$(id -g) -v "$PWD":/app -w /app composer:latest'
dphp composer install
dphp php artisan migrate --seed
docker run --rm -it -u $(id -u):$(id -g) -v "$PWD":/app -w /app -p 8000:8000 composer:latest \
  php artisan serve --host=0.0.0.0
```
</details>

## JSON API

Read-only API under `/api`, authenticated with [Sanctum](https://laravel.com/docs/sanctum) tokens.
Send `Accept: application/json` with every request.

| Method | URL | Auth | Description |
|---|---|---|---|
| `POST` | `/api/tokens` | – | Log in with `email`, `password` and an optional `device_name`; returns a token, valid 7 days. Max 5 tries per minute |
| `DELETE` | `/api/tokens` | token | Log out (revokes the token) |
| `GET` | `/api/recipes` | – | Paginated recipes; filters `search`, `category`, `quick=1`, `page` |
| `GET` | `/api/recipes/{id}` | – | One recipe with its ingredients (quantity + unit), steps and reviews |
| `GET` | `/api/me` | token | The logged-in user |
| `GET` | `/api/me/meal-plans` | token | Your meal plans from `from` (default today), with their recipes |

All routes are limited to 60 requests per minute (HTTP 429 above that).

```sh
# log in and keep the token
TOKEN=$(curl -s -X POST http://localhost:8000/api/tokens \
  -H "Accept: application/json" -d email=demo@example.com -d password=password \
  | php -r 'echo json_decode(stream_get_contents(STDIN))->token;')

curl -H "Accept: application/json" "http://localhost:8000/api/recipes?quick=1"
curl -H "Accept: application/json" http://localhost:8000/api/recipes/1
curl -H "Accept: application/json" -H "Authorization: Bearer $TOKEN" http://localhost:8000/api/me/meal-plans
curl -X DELETE -H "Accept: application/json" -H "Authorization: Bearer $TOKEN" http://localhost:8000/api/tokens
```

## Project rules

- **No query builder**: everything goes through Eloquent models and relationships.
  Never use `DB::table()`, `DB::select()`, `DB::raw()`, `whereRaw()`, `selectRaw()` or SQL joins
  (`->join()` on a query; `join()` on a **collection** is fine).
  Write to pivot tables with `attach()`, `sync()`, `toggle()` and `updateExistingPivot()`.
  Check before each commit: `grep -rnE "DB::|Raw\(" app routes database/seeders` must print nothing.
- Feature branch + pull request for each feature, and the other person reviews.

## Data model

```
User ──< Recipe >── Category
 │         │
 │         ├──< Review >── User
 │         ├──<> Ingredient      (pivot ingredient_recipe: quantity, unit)
 │         └──<> User            (pivot favorites)
 └──< MealPlan >── Recipe        (planned_for, meal_type, servings)
```

| Model | Relationships |
|---|---|
| `User` | hasMany `recipes`, `reviews`, `mealPlans` · belongsToMany `favorites` |
| `Recipe` | belongsTo `user`, `category` · belongsToMany `ingredients` (pivot) and `favoritedBy` · hasMany `reviews`, `mealPlans` · soft deletes |
| `Ingredient` | belongsToMany `recipes` (pivot) |
| `Category` | hasMany `recipes` |
| `Review` | belongsTo `user`, `recipe` |
| `MealPlan` | belongsTo `user`, `recipe` |

Enums: `Difficulty`, `MealType`, `Unit` (in `app/Enums`, used as Eloquent casts).

## Where each required concept is

| Requirement | Where |
|---|---|
| Routing | `routes/web.php` (named routes, groups, resource and shallow nested routes, `guest` / `auth` / `admin` middleware), `routes/api.php` |
| Controllers | `app/Http/Controllers` (resource controllers, invokable `HomeController` and `LocaleController`, `Admin\` and `Api\` namespaces) |
| Models | `app/Models` (+ custom pivot model `IngredientRecipe`) |
| Migrations | `database/migrations/2026_12_14_*` (foreign keys, unique constraints, soft deletes) |
| Views | `resources/views` (Blade components such as `<x-layout>`, `<x-input>`, `<x-recipe-card>`) |
| Relationships | see the data model above |
| Collections | **shopping list** (`app/Services/ShoppingList.php`: `flatMap`, `groupBy`, `map`, `sortBy`), planner grid (`MealPlanController`), rating breakdown (`RecipeController::show`), profile statistics (`UserProfileController`) |

Beyond the required list:

| Concept | Where |
|---|---|
| Authentication (hand-written) | `app/Http/Controllers/Auth` |
| Form requests and validation | `app/Http/Requests` |
| Policies and gates | `app/Policies`, `admin` gate in `AppServiceProvider` |
| Middleware | `EnsureUserIsAdmin` (`admin` alias), `SetLocale` (added to the `web` group), both registered in `bootstrap/app.php` |
| Localization | `lang/`, `SetLocale`, `LocaleController` (see below) |
| File uploads | recipe photos on the `public` disk (`RecipeController`) |
| Accessors and mutators | `Recipe::prepTime`, `Recipe::steps`, `User::initials`, `Ingredient::name` |
| Events and listeners | `RecipeFavorited` → `NotifyAuthorOfFavorite` |
| Model observer | `RecipeObserver` (`forceDeleted`: deletes the photo) |
| Notifications | `app/Notifications` (database and mail channels, queued reminder) |
| Artisan command, scheduler, queue | `SendMealPlanReminders`, `routes/console.php` |
| API resources, Sanctum tokens, rate limiting | `app/Http/Resources`, `app/Http/Controllers/Api`, `AppServiceProvider` |
| Enum casts, query scopes, soft deletes | `app/Enums`, `Recipe::quick()` / `Recipe::filter()`, admin trash |
| Pagination, `withAvg` / `withCount` aggregates | `RecipeController`, `Admin\CategoryController` |
| Factories and seeders | `database/factories`, `database/seeders` |
| Feature tests | `tests/Feature` |

## Languages (French / English)

The button in the nav switches the language. `LocaleController` saves the choice in the session, and
the `SetLocale` middleware calls `App::setLocale()` on each request. Recipes and categories are
written by users, so they are not translated. The API and the emails stay in English.

To add or translate a text:

1. Write the English text inside `__()`, with placeholders for the variable parts:
   `__('You rated this recipe :rating/5.', ['rating' => $review->rating])`
2. Add the same sentence to `lang/en.json` and `lang/fr.json`.

`php artisan test --filter=LocalizationTest` lists any sentence missing from these files.
Validation messages and field names are in `lang/fr/validation.php`.

## Work split

The remaining work is in the [GitHub issues](../../issues), split evenly between Lucas and
Pauline. One branch and one pull request per issue; the other person reviews.

## Weekly meal plan reminders

The application sends weekly email reminders to users who have not planned any meals for the following calendar week.

The reminder checks the period from **Monday to Sunday** and is scheduled to run every **Sunday at 18:00**.

### How it works

- The `meal-plan:reminders` Artisan command identifies users who have no meal plans scheduled for the following week.
- Users who already have at least one planned meal during that period are excluded.
- Notifications are sent by email using the `PlanYourWeekNotification` Laravel notification.
- Notifications implement `ShouldQueue`, so emails are processed asynchronously through Laravel's queue system.
- Users are processed in chunks of 100 to avoid loading all matching users into memory at once.

### Configuration

The application uses the database queue driver by default:

```env
QUEUE_CONNECTION=database
```

For local development, the mailer is configured to write emails to the application log:

```env
MAIL_MAILER=log
```

This allows you to test notifications without configuring an external mail service. Generated email content can be inspected in `storage/logs/laravel.log`.

### Running locally

To run the scheduled tasks locally, start the Laravel scheduler:

```bash
php artisan schedule:work
```

To process queued email notifications, open a **second terminal** and start the queue worker:

```bash
php artisan queue:work
```

Both processes must remain running while testing the complete reminder workflow.

### Preview reminders (dry run)

To see which users would receive a reminder without actually sending or queueing notifications, run:

```bash
php artisan meal-plan:reminders --dry-run
```

The command displays the users concerned and the date range being checked.

### Run the reminder manually

To execute the reminder command immediately instead of waiting for the scheduled Sunday execution:

```bash
php artisan meal-plan:reminders
```

Matching users will have their email notifications added to the queue.

### Check the scheduled tasks

To list the application's scheduled tasks and their next execution times:

```bash
php artisan schedule:list
```

### Run the tests

To run the automated test suite:

```bash
php artisan test
```

The reminder feature tests cover user selection, exclusion of users who already have a meal planned, and dry-run mode.

## Events and listeners

The application dispatches the `RecipeFavorited` event when a user adds a recipe to their favorites.

The `NotifyAuthorOfFavorite` listener sends a database notification to the recipe author.

The `RecipeObserver` automatically deletes the recipe image when a recipe is permanently deleted.

To list all registered events and listeners:

```bash
php artisan event:list
```
