<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /** GET /notifications: the user's notifications (Notifiable trait relationship). */
    public function index(Request $request): View
    {
        $notifications = $request->user()->notifications()->paginate(15);

        // Recipes deleted since the notification was sent get no link (it would be a 404).
        $liveRecipeIds = Recipe::whereKey($notifications->pluck('data.recipe_id')->filter()->unique())->pluck('id');

        return view('notifications.index', [
            'notifications' => $notifications,
            'liveRecipeIds' => $liveRecipeIds,
        ]);
    }

    /** POST /notifications/read */
    public function markAllAsRead(Request $request): RedirectResponse
    {
        // markAsRead() is a method of the DatabaseNotificationCollection returned by the relationship.
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('status', __('All notifications marked as read.'));
    }
}
