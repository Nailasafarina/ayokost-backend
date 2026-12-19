<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kost;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KostController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Kost::with('owner:id,name,email')->withCount('bookings');

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        if ($request->user() && $request->user()->role !== 'admin') {
            $query->where('user_id', $request->user()->id);
        }

        return response()->json([
            'status' => true,
            'data' => $query->latest()->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'price_per_month' => ['required', 'integer', 'min:0'],
            'total_rooms' => ['required', 'integer', 'min:1'],
            'available_rooms' => ['nullable', 'integer', 'min:0'],
            'facilities' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'image_url' => ['nullable', 'string'],
        ]);

        $ownerId = $request->user()?->id ?? User::where('role', 'pemilik')->value('id') ?? User::value('id');

        $kost = Kost::create([
            ...$validated,
            'user_id' => $ownerId,
            'city' => $validated['city'] ?? 'Pekanbaru',
            'available_rooms' => $validated['available_rooms'] ?? $validated['total_rooms'],
            'status' => 'active',
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Data kost berhasil ditambahkan',
            'data' => $kost,
        ], 201);
    }

    public function show(Kost $kost): JsonResponse
    {
        return response()->json([
            'status' => true,
            'data' => $kost->load(['owner:id,name,email', 'bookings']),
        ]);
    }

    public function update(Request $request, Kost $kost): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'address' => ['sometimes', 'string'],
            'city' => ['sometimes', 'string', 'max:100'],
            'price_per_month' => ['sometimes', 'integer', 'min:0'],
            'total_rooms' => ['sometimes', 'integer', 'min:1'],
            'available_rooms' => ['sometimes', 'integer', 'min:0'],
            'facilities' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'status' => ['sometimes', 'in:active,inactive'],
        ]);

        $kost->update($validated);

        return response()->json([
            'status' => true,
            'message' => 'Data kost berhasil diperbarui',
            'data' => $kost,
        ]);
    }

    public function destroy(Kost $kost): JsonResponse
    {
        $kost->delete();

        return response()->json([
            'status' => true,
            'message' => 'Data kost berhasil dihapus',
        ]);
    }
}
