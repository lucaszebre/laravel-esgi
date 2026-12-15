<x-layout :title="__('Admin · Trash')">
    <h1 class="text-2xl font-semibold">{{ __('Admin') }}</h1>
    <div class="mt-4"><x-admin-nav /></div>

    <h2 class="font-semibold">{{ __('Deleted recipes') }}</h2>
    <p class="mt-1 text-sm text-stone-600">{{ __('Recipes deleted by their authors stay here until they are restored or permanently deleted.') }}</p>

    <ul class="mt-4 space-y-3">
        @forelse ($recipes as $recipe)
            <li class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-stone-200 bg-white p-4 text-sm">
                <div>
                    <p class="font-medium">{{ $recipe->title }}</p>
                    <p class="text-stone-500">{{ __('by :name · deleted :time', ['name' => $recipe->user->name, 'time' => $recipe->deleted_at->diffForHumans()]) }}</p>
                </div>
                <div class="flex gap-3">
                    <form method="POST" action="{{ route('admin.trash.restore', $recipe) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="rounded-md border border-stone-300 px-3 py-1.5 hover:border-stone-500">{{ __('Restore') }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.trash.destroy', $recipe) }}" data-confirm="{{ __('Permanently delete ":title"? Its reviews are deleted too. This can\'t be undone.', ['title' => $recipe->title]) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-md border border-red-200 px-3 py-1.5 text-red-700 hover:border-red-400">{{ __('Delete forever') }}</button>
                    </form>
                </div>
            </li>
        @empty
            <li class="text-stone-600">{{ __('The trash is empty.') }}</li>
        @endforelse
    </ul>

    <div class="mt-6">{{ $recipes->links() }}</div>
</x-layout>
