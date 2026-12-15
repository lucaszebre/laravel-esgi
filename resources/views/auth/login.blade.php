<x-layout :title="__('Log in')">
    <div class="mx-auto max-w-sm">
        <h1 class="text-2xl font-semibold">{{ __('Log in') }}</h1>

        <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
            @csrf
            <x-input name="email" :label="__('Email')" type="email" required autofocus />
            <x-input name="password" :label="__('Password')" type="password" required />

            <label class="flex items-center gap-2 text-sm text-stone-700">
                <input type="checkbox" name="remember"> {{ __('Remember me') }}
            </label>

            <button type="submit" class="w-full rounded-md bg-stone-900 px-4 py-2 text-white hover:bg-stone-700">{{ __('Log in') }}</button>
        </form>

        <p class="mt-4 text-sm text-stone-600">
            {{ __('No account?') }} <a href="{{ route('register') }}" class="underline">{{ __('Sign up') }}</a>
        </p>
    </div>
</x-layout>
