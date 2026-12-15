<x-layout :title="__('Sign up')">
    <div class="mx-auto max-w-sm">
        <h1 class="text-2xl font-semibold">{{ __('Create an account') }}</h1>

        <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
            @csrf
            <x-input name="name" :label="__('Name')" required autofocus />
            <x-input name="email" :label="__('Email')" type="email" required />
            <x-input name="password" :label="__('Password')" type="password" required />
            <x-input name="password_confirmation" :label="__('Confirm password')" type="password" required />

            <button type="submit" class="w-full rounded-md bg-stone-900 px-4 py-2 text-white hover:bg-stone-700">{{ __('Sign up') }}</button>
        </form>

        <p class="mt-4 text-sm text-stone-600">
            {{ __('Already registered?') }} <a href="{{ route('login') }}" class="underline">{{ __('Log in') }}</a>
        </p>
    </div>
</x-layout>
