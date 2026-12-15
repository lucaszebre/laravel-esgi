@php($editing = $category->exists)

<x-layout :title="$editing ? __('Admin · Rename category') : __('Admin · New category')">
    <h1 class="text-2xl font-semibold">{{ __('Admin') }}</h1>
    <div class="mt-4"><x-admin-nav /></div>

    <h2 class="font-semibold">{{ $editing ? __('Rename ":name"', ['name' => $category->name]) : __('New category') }}</h2>

    <form method="POST" action="{{ $editing ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="mt-4 max-w-sm space-y-4">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <x-input name="name" :label="__('Name')" :value="$category->name" required maxlength="50" autofocus />

        <div class="flex items-center gap-4">
            <button type="submit" class="rounded-md bg-stone-900 px-4 py-2 text-white hover:bg-stone-700">{{ $editing ? __('Save') : __('Create') }}</button>
            <a href="{{ route('admin.categories.index') }}" class="text-sm text-stone-600 underline">{{ __('Cancel') }}</a>
        </div>
    </form>
</x-layout>
