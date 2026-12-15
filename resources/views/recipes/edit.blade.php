<x-layout :title="'Edit '.$recipe->title">
    <h1 class="text-2xl font-semibold">Edit "{{ $recipe->title }}"</h1>

    <form method="POST" action="{{ route('recipes.update', $recipe) }}" enctype="multipart/form-data" class="mt-6">
        @csrf
        @method('PUT')
        @include('recipes.partials.form')

        <div class="mt-8 flex items-center gap-4">
            <button type="submit" class="rounded-md bg-stone-900 px-4 py-2 text-white hover:bg-stone-700">Save changes</button>
            <a href="{{ route('recipes.show', $recipe) }}" class="text-sm text-stone-600 underline">Cancel</a>
        </div>
    </form>
</x-layout>
