# RecipeBox: recipe sharing & meal planner

ESGI Laravel project (binôme: Lucas & Pauline).

Users share recipes, review and save their favorites, plan their meals for the week,
and get a **shopping list** generated from that week's meal plan.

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
| Routing | `routes/web.php` (named routes, route groups, `guest` / `auth` middleware) |
| Controllers | `app/Http/Controllers` (invokable `HomeController`, `Auth\RegisterController`, `Auth\SessionController`) |
| Models | `app/Models` (+ custom pivot model `IngredientRecipe`) |
| Migrations | `database/migrations/2026_12_14_*` (foreign keys, unique constraints, soft deletes) |
| Views | `resources/views` (Blade components `<x-layout>` and `<x-input>`) |
| Relationships | see the data model above |
| Collections | **shopping list** (to do), seeders (`each`, `random`, `pluck`) |

Already done beyond the required list: hand-written authentication, enum casts, a custom
pivot model, a local scope (`Recipe::quick()`), soft deletes, `withAvg` aggregates,
factories and seeders.

## Work split

The remaining work is in the [GitHub issues](../../issues), split evenly between Lucas and
Pauline. One branch and one pull request per issue; the other person reviews.
