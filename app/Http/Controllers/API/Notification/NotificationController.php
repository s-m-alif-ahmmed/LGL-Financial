<?php

namespace App\Http\Controllers\API\Notification;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    use ApiResponse;

    public function getNotifications()
    {
        return response()->json([
            'status' => true,
            'message' => 'Notifications retrieved successfully',
            'notifications' => auth()->user()->notifications,
        ]);
    }

    public function markAsRead($id)
    {
        $notification = auth()->user()->notifications()->where('id', $id)->first();

        if ($notification) {
            $notification->markAsRead();
            return response()->json(['message' => 'Marked as read']);
        }

        return response()->json(['message' => 'Notification not found'], 404);
    }

}
