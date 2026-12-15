<x-layout title="Admin · Categories">
    <h1 class="text-2xl font-semibold">Admin</h1>
    <div class="mt-4"><x-admin-nav /></div>

    <div class="flex items-center justify-between">
        <h2 class="font-semibold">Categories</h2>
        <a href="{{ route('admin.categories.create') }}" class="rounded-md bg-stone-900 px-3 py-1.5 text-sm text-white hover:bg-stone-700">New category</a>
    </div>

    <table class="mt-4 w-full overflow-hidden rounded-lg border border-stone-200 bg-white text-sm">
        <thead class="bg-stone-100 text-left text-stone-600">
            <tr>
                <th class="px-4 py-2 font-medium">Name</th>
                <th class="px-4 py-2 font-medium">Recipes</th>
                <th class="px-4 py-2"><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-stone-100">
            @forelse ($categories as $category)
                <tr>
                    <td class="px-4 py-2">
                        <a href="{{ route('recipes.index', ['category' => $category->id]) }}" class="hover:underline">{{ $category->name }}</a>
                    </td>
                    <td class="px-4 py-2 text-stone-600">{{ $category->recipes_count }}</td>
                    <td class="px-4 py-2">
                        <div class="flex justify-end gap-3">
                            <a href="{{ route('admin.categories.edit', $category) }}" class="underline">Rename</a>
                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}"
                                  data-confirm="Delete &quot;{{ $category->name }}&quot;? Its {{ $category->recipes_count }} recipe(s) will become uncategorized.">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-700 underline">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" class="px-4 py-6 text-center text-stone-600">No categories yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</x-layout>
