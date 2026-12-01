<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use App\Support\ActivityNotificationPresenter;

class NotificationController extends Controller
{
    public function count(ActivityNotificationPresenter $presenter): JsonResponse
    {
        $userId = auth()->id();
        $role = auth()->user()->role;
        $notifications = DB::table('activity_notifications')->where('user_id', $userId)->orderByDesc('created_at')->orderByDesc('id')->limit(3)->get()->map(fn ($notification) => [
            'id' => $notification->id,
            'message' => $notification->message,
            'read' => $notification->read_at !== null,
            'created_at' => \Carbon\Carbon::parse($notification->created_at)->diffForHumans(),
            'order_id' => $notification->order_id,
            'category' => $presenter->category($notification->message),
            'destination' => $presenter->destination($notification, $role),
        ])->values();

        return response()->json([
            'unread' => DB::table('activity_notifications')->where('user_id', $userId)->whereNull('read_at')->count(),
            'has_notifications' => $notifications->isNotEmpty(),
            'notifications' => $notifications,
        ]);
    }

    public function update(\Illuminate\Http\Request $request, int $id): JsonResponse|RedirectResponse
    {
        $notification = DB::table('activity_notifications')->where('user_id', auth()->id())->where('id', $id)->first();
        abort_unless($notification, 404);
        DB::table('activity_notifications')->where('user_id', auth()->id())->where('id', $id)->whereNull('read_at')->update(['read_at' => now(), 'updated_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Notification marked as read.');
    }

    public function readAll(\Illuminate\Http\Request $request): JsonResponse|RedirectResponse
    {
        DB::table('activity_notifications')->where('user_id', auth()->id())->whereNull('read_at')->update(['read_at' => now(), 'updated_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'All notifications marked as read.');
    }
}
