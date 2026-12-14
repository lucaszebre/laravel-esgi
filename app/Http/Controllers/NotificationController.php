<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /** GET /notifications: the user's notifications (Notifiable trait relationship). */
    public function index(Request $request): View
    {
        return view('notifications.index', [
            'notifications' => $request->user()->notifications()->paginate(15),
        ]);
    }

    /** POST /notifications/read */
    public function markAllAsRead(Request $request): RedirectResponse
    {
        // markAsRead() is a method of the DatabaseNotificationCollection returned by the relationship.
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('status', 'All notifications marked as read.');
    }
}
