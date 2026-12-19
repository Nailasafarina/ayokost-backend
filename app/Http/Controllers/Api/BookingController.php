<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\Kost;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Booking::with(['kost:id,name,city,latitude,longitude', 'transactions']);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('kost_id')) {
            $query->where('kost_id', $request->integer('kost_id'));
        }

        return response()->json([
            'status' => true,
            'data' => $query->latest()->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kost_id' => ['required', 'exists:kosts,id'],
            'tenant_name' => ['required', 'string', 'max:255'],
            'tenant_email' => ['nullable', 'email'],
            'tenant_phone' => ['nullable', 'string', 'max:30'],
            'room_number' => ['required', 'string', 'max:50'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'monthly_price' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', 'in:pending,active,completed,cancelled'],
        ]);

        $kost = Kost::findOrFail($validated['kost_id']);

        $booking = Booking::create([
            ...$validated,
            'monthly_price' => $validated['monthly_price'] ?? $kost->price_per_month,
            'status' => $validated['status'] ?? 'active',
        ]);

        if ($kost->available_rooms > 0) {
            $kost->decrement('available_rooms');
        }

        AppNotification::create([
            'user_id' => $kost->user_id,
            'title' => 'Penyewa Baru Terdaftar',
            'body' => "{$booking->tenant_name} menempati {$booking->room_number} ({$kost->name}).",
            'type' => 'booking',
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Data penyewa/booking berhasil ditambahkan',
            'data' => $booking->load('kost:id,name'),
        ], 201);
    }

    public function show(Booking $booking): JsonResponse
    {
        return response()->json([
            'status' => true,
            'data' => $booking->load(['kost', 'transactions', 'shippingOrders']),
        ]);
    }

    public function update(Request $request, Booking $booking): JsonResponse
    {
        $validated = $request->validate([
            'tenant_name' => ['sometimes', 'string', 'max:255'],
            'tenant_email' => ['nullable', 'email'],
            'tenant_phone' => ['nullable', 'string', 'max:30'],
            'room_number' => ['sometimes', 'string', 'max:50'],
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['sometimes', 'date'],
            'monthly_price' => ['sometimes', 'integer', 'min:0'],
            'status' => ['sometimes', 'in:pending,active,completed,cancelled'],
        ]);

        $booking->update($validated);

        return response()->json([
            'status' => true,
            'message' => 'Data penyewa berhasil diperbarui',
            'data' => $booking->load('kost:id,name'),
        ]);
    }

    public function destroy(Booking $booking): JsonResponse
    {
        $booking->delete();

        return response()->json([
            'status' => true,
            'message' => 'Data penyewa berhasil dihapus',
        ]);
    }
}
