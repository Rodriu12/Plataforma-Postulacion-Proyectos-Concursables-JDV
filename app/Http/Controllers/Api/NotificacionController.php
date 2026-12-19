<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificacionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $notifications = $request->user()->notifications()->latest()->get();

        return response()->json([
            'unread_count' => $request->user()->unreadNotifications()->count(),
            'notificaciones' => $notifications->map(fn (DatabaseNotification $notification) => [
                'id' => $notification->id,
                'title' => data_get($notification->data, 'title', ''),
                'body' => data_get($notification->data, 'body'),
                'read_at' => $notification->read_at,
                'created_at' => $notification->created_at,
            ]),
        ]);
    }

    public function marcarLeida(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $readAt = $notification->read_at;
        $notification->markAsRead();

        app(AuditService::class)->record(
            action: 'marked_read',
            module: 'notificaciones',
            subject: $notification,
            description: 'Marcó una notificación como leída.',
            oldValues: ['read_at' => $readAt],
            newValues: ['read_at' => $notification->read_at],
            origin: 'android',
            actor: $request->user(),
        );

        return response()->json(['unread_count' => $request->user()->unreadNotifications()->count()]);
    }

    public function marcarTodasLeidas(Request $request): JsonResponse
    {
        $count = $request->user()->unreadNotifications()->count();
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        app(AuditService::class)->record(
            action: 'marked_all_read',
            module: 'notificaciones',
            description: 'Marcó todas sus notificaciones como leídas.',
            newValues: ['count' => $count],
            origin: 'android',
            actor: $request->user(),
        );

        return response()->json(['unread_count' => 0]);
    }
}
