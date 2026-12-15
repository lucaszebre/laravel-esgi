<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    /** POST /locale: remember the chosen language; the SetLocale middleware applies it on each request. */
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in(array_keys(config('app.locales')))],
        ]);

        $request->session()->put('locale', $validated['locale']);

        return back();
    }
}
