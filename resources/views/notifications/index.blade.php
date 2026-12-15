<x-layout title="Notifications">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-semibold">Notifications</h1>
        @if (auth()->user()->unreadNotifications()->exists())
            <form method="POST" action="{{ route('notifications.read') }}">
                @csrf
                <button type="submit" class="text-sm text-stone-600 underline hover:text-stone-900">Mark all as read</button>
            </form>
        @endif
    </div>

    <ul class="mt-6 space-y-3">
        @forelse ($notifications as $notification)
            <li @class(['rounded-lg border p-4 text-sm', 'border-amber-300 bg-amber-50' => $notification->unread(), 'border-stone-200 bg-white' => $notification->read()])>
                <div class="flex items-center justify-between gap-4">
                    <p>
                        @if (isset($notification->data['reviewer_name']))
                            <span class="font-medium">{{ $notification->data['reviewer_name'] }}</span>
                            rated
                        @elseif (isset($notification->data['user_name']))
                            <span class="font-medium">{{ $notification->data['user_name'] }}</span>
                            a ajouté votre recette
                        @endif

                        @if ($liveRecipeIds->contains($notification->data['recipe_id']))
                            <a href="{{ route('recipes.show', $notification->data['recipe_id']) }}#reviews" class="underline">
                                {{ $notification->data['recipe_title'] }}
                            </a>
                        @else
                            {{ $notification->data['recipe_title'] }}
                            <span class="text-stone-500">(deleted)</span>
                        @endif

                        @if (isset($notification->data['rating']))
                            {{ $notification->data['rating'] }}/5
                        @elseif (isset($notification->data['user_name']))
                            en favori.
                        @endif
                    </p>
                    <span class="shrink-0 text-xs text-stone-500">{{ $notification->created_at->diffForHumans() }}</span>
                </div>
            </li>
        @empty
            <li class="text-stone-600">No notifications yet.</li>
        @endforelse
    </ul>

    <div class="mt-6">{{ $notifications->links() }}</div>
</x-layout>
