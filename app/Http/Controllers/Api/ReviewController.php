<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kost;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ReviewController extends Controller
{
    public function index(): JsonResponse
    {
        $reviews = Review::with(['user:id,name', 'kost:id,name'])
            ->latest()
            ->get()
            ->map(function (Review $review) {
                return [
                    ...$this->formatReview($review),
                    'tenant_name' => $review->tenant_name ?? $review->user?->name ?? 'Penyewa',
                    'comment' => $review->komentar ?? '',
                    'kost' => $review->kost ? [
                        'id' => $review->kost->id,
                        'name' => $review->kost->name,
                    ] : null,
                ];
            });

        $avg = $reviews->count() > 0 ? round((float) $reviews->avg('rating'), 1) : 4.8;

        return response()->json([
            'status' => true,
            'data' => [
                'average_rating' => $avg,
                'total_reviews' => $reviews->count(),
                'reviews' => $reviews->values(),
            ],
        ]);
    }

    public function indexByKost(int $id): JsonResponse
    {
        $kost = Kost::findOrFail($id);

        $reviews = Review::with('user:id,name')
            ->where('kost_id', $kost->id)
            ->latest()
            ->get()
            ->map(fn (Review $review) => $this->formatReview($review));

        $totalReviews = $reviews->count();
        $averageRating = $totalReviews > 0
            ? round((float) $reviews->avg('rating'), 2)
            : 0.0;

        return response()->json([
            'status' => true,
            'average_rating' => $averageRating,
            'total_reviews' => $totalReviews,
            'data' => $reviews->values(),
        ]);
    }

    public function myReviews(Request $request): JsonResponse
    {
        $user = $request->user();

        $reviews = Review::with([
            'user:id,name',
            'kost:id,name,address,city,type,price_per_month,image_url,rating,total_reviews',
        ])
            ->where('user_id', $user->id)
            ->latest('updated_at')
            ->get()
            ->map(function (Review $review) {
                return [
                    ...$this->formatReview($review),
                    'kost' => $review->kost ? [
                        'id' => $review->kost->id,
                        'name' => $review->kost->name,
                        'address' => $review->kost->address,
                        'city' => $review->kost->city,
                        'type' => $review->kost->type,
                        'price_per_month' => $review->kost->price_per_month,
                        'image_url' => $review->kost->image_url,
                        'rating' => (float) ($review->kost->rating ?? 0),
                        'total_reviews' => (int) ($review->kost->total_reviews ?? 0),
                    ] : null,
                ];
            });

        return response()->json([
            'status' => true,
            'total_reviews' => $reviews->count(),
            'data' => $reviews->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kost_id' => ['required', 'integer', 'exists:kosts,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'komentar' => ['nullable', 'string', 'max:2000'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:100'],
        ]);

        $user = $request->user();
        $kost = Kost::findOrFail($validated['kost_id']);

        $review = Review::updateOrCreate(
            [
                'kost_id' => $kost->id,
                'user_id' => $user->id,
            ],
            [
                'rating' => $validated['rating'],
                'komentar' => $validated['komentar'] ?? null,
                'tags' => $validated['tags'] ?? null,
            ]
        );

        $review->load('user:id,name');
        $summary = $this->recalculateKostRating($kost);

        return response()->json([
            'status' => true,
            'message' => $review->wasRecentlyCreated
                ? 'Ulasan berhasil ditambahkan'
                : 'Ulasan berhasil diperbarui',
            'average_rating' => $summary['average_rating'],
            'total_reviews' => $summary['total_reviews'],
            'data' => $this->formatReview($review),
        ], $review->wasRecentlyCreated ? 201 : 200);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $review = Review::findOrFail($id);

        if ($review->user_id !== $request->user()->id) {
            return response()->json([
                'status' => false,
                'message' => 'Anda tidak memiliki izin untuk mengubah ulasan ini',
            ], 403);
        }

        $validated = $request->validate([
            'rating' => ['sometimes', 'required', 'integer', 'min:1', 'max:5'],
            'komentar' => ['nullable', 'string', 'max:2000'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:100'],
        ]);

        $review->update($validated);
        $review->load('user:id,name');

        $summary = $this->recalculateKostRating($review->kost);

        return response()->json([
            'status' => true,
            'message' => 'Ulasan berhasil diperbarui',
            'average_rating' => $summary['average_rating'],
            'total_reviews' => $summary['total_reviews'],
            'data' => $this->formatReview($review),
        ]);
    }

    public function reply(Request $request, Review $review): JsonResponse
    {
        $validated = $request->validate([
            'owner_reply' => ['required', 'string', 'max:1000'],
        ]);

        $review->update([
            'owner_reply' => $validated['owner_reply'],
            'replied_at' => now(),
        ]);

        $review->load(['user:id,name', 'kost:id,name']);

        return response()->json([
            'status' => true,
            'message' => 'Balasan ulasan berhasil disimpan',
            'data' => $this->formatReview($review),
        ]);
    }

    /**
     * @return array{average_rating: float, total_reviews: int}
     */
    private function recalculateKostRating(Kost $kost): array
    {
        $totalReviews = Review::where('kost_id', $kost->id)->count();
        $averageRating = $totalReviews > 0
            ? round((float) Review::where('kost_id', $kost->id)->avg('rating'), 2)
            : 0.0;

        $updates = [];
        if (Schema::hasColumn('kosts', 'rating')) {
            $updates['rating'] = $averageRating;
        }
        if (Schema::hasColumn('kosts', 'total_reviews')) {
            $updates['total_reviews'] = $totalReviews;
        }

        if (! empty($updates)) {
            $kost->update($updates);
        }

        return [
            'average_rating' => $averageRating,
            'total_reviews' => $totalReviews,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatReview(Review $review): array
    {
        return [
            'id' => $review->id,
            'kost_id' => $review->kost_id,
            'user_id' => $review->user_id,
            'user_name' => $review->user?->name ?? $review->tenant_name ?? 'Pengguna',
            'rating' => $review->rating,
            'komentar' => $review->komentar,
            'tags' => $review->tags ?? [],
            'owner_reply' => $review->owner_reply,
            'replied_at' => $review->replied_at?->toISOString(),
            'tanggal' => $review->updated_at?->toDateString() ?? $review->created_at?->toDateString(),
            'created_at' => $review->created_at?->toISOString(),
            'updated_at' => $review->updated_at?->toISOString(),
        ];
    }
}
