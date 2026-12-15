<x-layout :title="__('Notifications')">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-semibold">{{ __('Notifications') }}</h1>
        @if (auth()->user()->unreadNotifications()->exists())
            <form method="POST" action="{{ route('notifications.read') }}">
                @csrf
                <button type="submit" class="text-sm text-stone-600 underline hover:text-stone-900">{{ __('Mark all as read') }}</button>
            </form>
        @endif
    </div>

    <ul class="mt-6 space-y-3">
        @forelse ($notifications as $notification)
            <li @class(['rounded-lg border p-4 text-sm', 'border-amber-300 bg-amber-50' => $notification->unread(), 'border-stone-200 bg-white' => $notification->read()])>
                <div class="flex items-center justify-between gap-4">
                    @php
                        // The whole sentence is translated at once (word order differs in French), with the recipe link
                        // as a placeholder. It is printed unescaped, so every user text in it goes through e().
                        $data = $notification->data;
                        $isReview = isset($data['rating']);
                        $recipeUrl = route('recipes.show', $data['recipe_id']).($isReview ? '#reviews' : '');
                        $recipe = $liveRecipeIds->contains($data['recipe_id'])
                            ? '<a href="'.e($recipeUrl).'" class="underline">'.e($data['recipe_title']).'</a>'
                            : e($data['recipe_title']).' <span class="text-stone-500">'.e(__('(deleted)')).'</span>';
                        $name = '<span class="font-medium">'.e($isReview ? $data['reviewer_name'] : $data['user_name']).'</span>';
                    @endphp
                    <p>
                        @if ($isReview)
                            {!! __(':name rated :recipe :rating/5', ['name' => $name, 'recipe' => $recipe, 'rating' => (int) $data['rating']]) !!}
                        @else
                            {!! __(':name added your recipe :recipe to their favorites.', ['name' => $name, 'recipe' => $recipe]) !!}
                        @endif
                    </p>
                    <span class="shrink-0 text-xs text-stone-500">{{ $notification->created_at->diffForHumans() }}</span>
                </div>
            </li>
        @empty
            <li class="text-stone-600">{{ __('No notifications yet.') }}</li>
        @endforelse
    </ul>

    <div class="mt-6">{{ $notifications->links() }}</div>
</x-layout>
