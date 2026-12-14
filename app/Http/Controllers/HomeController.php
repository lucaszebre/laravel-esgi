<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $recipes = Recipe::with(['user', 'category'])
            ->withAvg('reviews', 'rating')
            ->latest()
            ->latest('id')
            ->take(6)
            ->get();

        return view('home', ['recipes' => $recipes]);
    }
}
