<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = AppNotification::query()->latest();
        if ($request->user()) {
            $query->where('user_id', $request->user()->id);
        }

        return response()->json([
            'status' => true,
            'data' => $query->take(30)->get(),
        ]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $query = AppNotification::where('is_read', false);
        if ($request->user()) {
            $query->where('user_id', $request->user()->id);
        }
        $query->update(['is_read' => true]);

        return response()->json([
            'status' => true,
            'message' => 'Semua notifikasi ditandai sudah dibaca',
        ]);
    }
}
