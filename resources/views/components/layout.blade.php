@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-50 text-stone-900 antialiased">
    <header class="border-b border-stone-200 bg-white">
        <nav class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-x-6 gap-y-2 px-4 py-3 whitespace-nowrap">
            <div class="flex items-center gap-6">
                <a href="{{ route('home') }}" class="text-lg font-semibold">{{ config('app.name') }}</a>
                <a href="{{ route('recipes.index') }}" @class(['text-sm', 'font-medium text-stone-900' => request()->routeIs('recipes.*'), 'text-stone-600 hover:text-stone-900' => ! request()->routeIs('recipes.*')])>{{ __('Recipes') }}</a>
                @can('admin')
                    <a href="{{ route('admin.home') }}" @class(['text-sm', 'font-medium text-stone-900' => request()->routeIs('admin.*'), 'text-stone-600 hover:text-stone-900' => ! request()->routeIs('admin.*')])>{{ __('Admin') }}</a>
                @endcan
            </div>

            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
                @auth
                    <a
                        href="{{ route('planner.index') }}"
                        @class([
                            'text-sm',
                            'font-medium text-stone-900' => request()->routeIs('planner.*'),
                            'text-stone-600 hover:text-stone-900' => ! request()->routeIs('planner.*'),
                        ])
                    >
                        {{ __('Meal planner') }}
                    </a>
                    <a
                        href="{{ route('shopping-list.index') }}"
                        @class([
                            'text-sm',
                            'font-medium text-stone-900' => request()->routeIs('shopping-list.*'),
                            'text-stone-600 hover:text-stone-900' => ! request()->routeIs('shopping-list.*'),
                        ])
                    >
                        {{ __('Shopping list') }}
                    </a>
                    <a href="{{ route('recipes.create') }}" class="rounded-md bg-stone-900 px-3 py-1.5 text-white hover:bg-stone-700">{{ __('New recipe') }}</a>
                    @php($unread = auth()->user()->unreadNotifications()->count())
                    <a href="{{ route('notifications.index') }}" class="relative text-stone-600 hover:text-stone-900" aria-label="{{ __('Notifications (:count unread)', ['count' => $unread]) }}">
                        {{ __('Notifications') }}
                        @if ($unread)
                            <span class="ml-1 rounded-full bg-amber-500 px-1.5 py-0.5 text-xs font-semibold text-white">{{ $unread }}</span>
                        @endif
                    </a>
                    <div class="flex items-center gap-2">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-stone-200 text-xs font-semibold text-stone-700">
                            {{ auth()->user()->initials }}
                        </span>
                        <span class="text-stone-600">{{ auth()->user()->name }}</span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-stone-600 hover:text-stone-900">{{ __('Log out') }}</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="text-stone-600 hover:text-stone-900">{{ __('Log in') }}</a>
                    <a href="{{ route('register') }}" class="rounded-md bg-stone-900 px-3 py-1.5 text-white hover:bg-stone-700">{{ __('Sign up') }}</a>
                @endauth

                {{-- One button per other language (config/app.php: locales) --}}
                <form method="POST" action="{{ route('locale.update') }}" class="flex gap-2">
                    @csrf
                    @foreach (config('app.locales') as $code => $language)
                        @continue($code === app()->getLocale())
                        <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}" aria-label="{{ $language }}" title="{{ $language }}"
                                class="rounded-md border border-stone-300 px-2 py-1 text-xs font-medium text-stone-600 uppercase hover:border-stone-500">{{ $code }}</button>
                    @endforeach
                </form>
            </div>
        </nav>
    </header>

    <main class="mx-auto max-w-5xl px-4 py-8">
        @if (session('status'))
            <p class="mb-6 rounded-md bg-emerald-50 px-4 py-2 text-sm text-emerald-800">{{ session('status') }}</p>
        @endif

        {{ $slot }}
    </main>
</body>
</html>
