<?php

namespace App\Http\Controllers;

use App\Services\Notifications\NotificationPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(private NotificationPresenter $presenter) {}

    public function read(Request $request, string $notification): RedirectResponse
    {
        $matched = $request->user()
            ->notifications()
            ->find($notification);

        abort_if($matched === null, 404);

        $matched->markAsRead();

        return redirect()->to($this->presenter->urlFor($matched, $request->user()));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('status', __('All notifications marked as read.'));
    }
}
