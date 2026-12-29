<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kost;
use App\Models\KostLike;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $kosts = $user->likedKosts()
            ->with('owner:id,name,email')
            ->withCount(['bookings', 'reviews'])
            ->withAvg('reviews', 'rating')
            ->orderByDesc('kost_likes.created_at')
            ->get()
            ->map(function (Kost $kost) {
                $kost->rating = $kost->reviews_avg_rating !== null
                    ? round((float) $kost->reviews_avg_rating, 2)
                    : (float) ($kost->rating ?? 0);
                $kost->total_reviews = (int) ($kost->reviews_count ?? $kost->total_reviews ?? 0);
                $kost->is_liked = true;
                $kost->is_favorite = true;

                return $kost;
            });

        return response()->json([
            'status' => true,
            'data' => $kosts,
            'liked_kost_ids' => $kosts->pluck('id')->values(),
        ]);
    }

    public function toggle(Request $request, Kost $kost): JsonResponse
    {
        $user = $request->user();

        $existing = KostLike::where('user_id', $user->id)
            ->where('kost_id', $kost->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $isLiked = false;
            $message = 'Kost dihapus dari favorit';
        } else {
            KostLike::create([
                'user_id' => $user->id,
                'kost_id' => $kost->id,
            ]);
            $isLiked = true;
            $message = 'Kost ditambahkan ke favorit';
        }

        return response()->json([
            'status' => true,
            'message' => $message,
            'data' => [
                'kost_id' => $kost->id,
                'is_liked' => $isLiked,
                'is_favorite' => $isLiked,
                'likes_count' => $kost->likes()->count(),
            ],
        ]);
    }
}
