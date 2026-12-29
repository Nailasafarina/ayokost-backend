<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kost;
use App\Models\KostLike;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KostController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Kost::with('owner:id,name,email')
            ->withCount(['bookings', 'reviews'])
            ->withAvg('reviews', 'rating');

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }

        $authUser = $request->user('sanctum');

        if ($request->boolean('mine') && $authUser && $authUser->role !== 'admin') {
            $query->where('user_id', $authUser->id);
        }

        $likedLookup = $authUser
            ? array_flip(KostLike::where('user_id', $authUser->id)->pluck('kost_id')->all())
            : [];

        $kosts = $query->latest()->get()->map(function (Kost $kost) use ($likedLookup) {
            $kost->rating = $kost->reviews_avg_rating !== null
                ? round((float) $kost->reviews_avg_rating, 2)
                : (float) ($kost->rating ?? 0);
            $kost->total_reviews = (int) ($kost->reviews_count ?? $kost->total_reviews ?? 0);
            $isLiked = isset($likedLookup[$kost->id]);
            $kost->is_liked = $isLiked;
            $kost->is_favorite = $isLiked;

            return $kost;
        });

        return response()->json([
            'status' => true,
            'data' => $kosts,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'string', 'in:Laki - Laki,Perempuan,Campur'],
            'category' => ['nullable', 'string', 'max:30'],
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

        $rawType = $validated['type'] ?? $validated['category'] ?? 'Campur';
        $normalizedType = strcasecmp($rawType, 'Laki-laki') === 0 ? 'Laki - Laki' : $rawType;

        $kost = Kost::create([
            ...$validated,
            'user_id' => $ownerId,
            'city' => $validated['city'] ?? 'Pekanbaru',
            'type' => $normalizedType,
            'category' => $validated['category'] ?? $normalizedType,
            'available_rooms' => $validated['available_rooms'] ?? $validated['total_rooms'],
            'status' => 'active',
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Data kost berhasil ditambahkan',
            'data' => $kost,
        ], 201);
    }

    public function show(Request $request, Kost $kost): JsonResponse
    {
        $kost->load(['owner:id,name,email', 'bookings'])
            ->loadCount('reviews')
            ->loadAvg('reviews', 'rating');

        $kost->rating = $kost->reviews_avg_rating !== null
            ? round((float) $kost->reviews_avg_rating, 2)
            : (float) ($kost->rating ?? 0);
        $kost->total_reviews = (int) ($kost->reviews_count ?? $kost->total_reviews ?? 0);

        $authUser = $request->user('sanctum');
        $isLiked = $authUser
            ? KostLike::where('user_id', $authUser->id)->where('kost_id', $kost->id)->exists()
            : false;
        $kost->is_liked = $isLiked;
        $kost->is_favorite = $isLiked;

        return response()->json([
            'status' => true,
            'data' => $kost,
        ]);
    }

    public function update(Request $request, Kost $kost): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'address' => ['sometimes', 'string'],
            'city' => ['sometimes', 'string', 'max:100'],
            'type' => ['sometimes', 'string', 'in:Laki - Laki,Perempuan,Campur'],
            'category' => ['sometimes', 'string', 'max:30'],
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
