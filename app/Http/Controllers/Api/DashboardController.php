<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\Kost;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $kostQuery = Kost::query();
        if ($user && $user->role !== 'admin') {
            $kostQuery->where('user_id', $user->id);
        }
        $kostIds = $kostQuery->pluck('id');

        $totalKost = $kostIds->count();
        $activeTenants = Booking::whereIn('kost_id', $kostIds)->where('status', 'active')->count();
        $totalBalance = Transaction::whereHas('booking', fn ($q) => $q->whereIn('kost_id', $kostIds))
            ->where('status', 'paid')
            ->sum('amount');
        $pendingAmount = Transaction::whereHas('booking', fn ($q) => $q->whereIn('kost_id', $kostIds))
            ->where('status', 'pending')
            ->sum('amount');

        $latestTenants = Booking::with('kost:id,name')
            ->whereIn('kost_id', $kostIds)
            ->latest()
            ->take(5)
            ->get();

        $unreadNotifications = $user
            ? AppNotification::where('user_id', $user->id)->where('is_read', false)->count()
            : AppNotification::where('is_read', false)->count();

        return response()->json([
            'status' => true,
            'data' => [
                'owner_name' => $user?->name ?? 'Hakim',
                'total_kost' => $totalKost,
                'active_tenants' => $activeTenants,
                'total_balance' => (int) $totalBalance,
                'pending_balance' => (int) $pendingAmount,
                'unread_notifications' => $unreadNotifications,
                'latest_tenants' => $latestTenants,
            ],
        ]);
    }
}
