<?php

namespace App\Http\Controllers;

use App\Support\AppContext;

/** In-app notifications (the bell). A user only ever sees their own. */
class NotificationController extends Controller
{
    public function __construct(private AppContext $context)
    {
    }

    public function index()
    {
        return view('notifications.index', [
            'items' => $this->context->user()->getNotificationList(),
        ]);
    }

    /** Mark as read and go to the tracking, switching company first when it belongs to another one. */
    public function open(string $id)
    {
        $notification = $this->context->user()->findNotificationOrFail($id);
        $notification->markAsRead();

        $uuid = $notification->data['tracking_uuid'] ?? null;
        $companyId = (int) ($notification->data['company_id'] ?? 0);
        if (! $uuid) {
            return redirect()->route('notifications.index');
        }

        // The tracking page checks access again; switching only works for the user's own companies
        if ($companyId && $companyId !== $this->context->companyId()) {
            $this->context->switchCompany($companyId);
        }

        return redirect()->route('tracking.show', $uuid);
    }

    /**
     * Bell refresh (polled by arista.js): unread count, the latest items for toasts,
     * and the dropdown content rendered by the same partial as the header.
     */
    public function poll()
    {
        $summary = $this->context->user()->notificationSummary();

        return response()->json([
            'unread' => $summary['unread'],
            'items' => collect($summary['items'])
                ->map(fn ($n) => ['id' => $n['id'], 'title' => $n['title'], 'body' => $n['body'],
                    'read' => $n['read'], 'url' => $n['url'], 'color' => $n['color']])
                ->values(),
            'html' => view('notifications._menu', ['notif' => $summary])->render(),
        ])->header('Cache-Control', 'no-store');
    }

    public function readAll()
    {
        $this->context->user()->markAllNotificationsRead();

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
