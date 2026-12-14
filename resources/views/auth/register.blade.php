<x-layout title="Sign up">
    <div class="mx-auto max-w-sm">
        <h1 class="text-2xl font-semibold">Create an account</h1>

        <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
            @csrf
            <x-input name="name" label="Name" required autofocus />
            <x-input name="email" label="Email" type="email" required />
            <x-input name="password" label="Password" type="password" required />
            <x-input name="password_confirmation" label="Confirm password" type="password" required />

            <button type="submit" class="w-full rounded-md bg-stone-900 px-4 py-2 text-white hover:bg-stone-700">Sign up</button>
        </form>

        <p class="mt-4 text-sm text-stone-600">
            Already registered? <a href="{{ route('login') }}" class="underline">Log in</a>
        </p>
    </div>
</x-layout>
