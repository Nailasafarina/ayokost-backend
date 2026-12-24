<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\Kost;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Booking::with([
            'kost:id,name,address,city,type,price_per_month,image_url,latitude,longitude',
            'transactions',
        ]);

        if ($user = $request->user()) {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('kost_id')) {
            $query->where('kost_id', $request->integer('kost_id'));
        }

        $bookings = $query->latest()->get()->map(fn (Booking $booking) => $this->formatBooking($booking));

        return response()->json([
            'status' => true,
            'data' => $bookings->values(),
        ]);
    }

    public function myBookings(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Booking::with([
            'kost:id,name,address,city,type,price_per_month,image_url,latitude,longitude',
            'transactions',
        ])->where('user_id', $user->id);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $bookings = $query->latest()->get()->map(fn (Booking $booking) => $this->formatBooking($booking));

        return response()->json([
            'status' => true,
            'data' => $bookings->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kost_id' => ['required', 'integer', 'exists:kosts,id'],
            'tanggal_masuk' => ['required', 'date'],
            'tipe_sewa' => ['nullable', 'in:harian,mingguan,bulanan'],
            'durasi' => ['nullable', 'integer', 'min:1', 'max:365'],
            'durasi_bulan' => ['nullable', 'integer', 'min:1', 'max:24'],
            'end_date' => ['nullable', 'date', 'after_or_equal:tanggal_masuk'],
            'tanggal_keluar' => ['nullable', 'date', 'after_or_equal:tanggal_masuk'],
            'total_harga' => ['nullable', 'integer', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'metode_pembayaran' => ['nullable', 'string', 'max:100'],
            'room_number' => ['nullable', 'string', 'max:50'],
            'tenant_name' => ['nullable', 'string', 'max:255'],
            'tenant_email' => ['nullable', 'email'],
            'tenant_phone' => ['nullable', 'string', 'max:30'],
        ]);

        $user = $request->user();
        $kost = Kost::findOrFail($validated['kost_id']);

        $tanggalMasuk = Carbon::parse($validated['tanggal_masuk']);
        $tipeSewa = $validated['tipe_sewa'] ?? 'bulanan';
        $durasi = (int) ($validated['durasi'] ?? $validated['durasi_bulan'] ?? 1);
        $durasiBulan = $tipeSewa === 'bulanan' ? $durasi : 0;

        if (! empty($validated['end_date'])) {
            $endDate = Carbon::parse($validated['end_date']);
        } elseif (! empty($validated['tanggal_keluar'])) {
            $endDate = Carbon::parse($validated['tanggal_keluar']);
        } else {
            $endDate = match ($tipeSewa) {
                'harian' => $tanggalMasuk->copy()->addDays($durasi),
                'mingguan' => $tanggalMasuk->copy()->addWeeks($durasi),
                default => $tanggalMasuk->copy()->addMonths($durasi),
            };
        }

        $monthlyPrice = (int) $kost->price_per_month;
        if (array_key_exists('total_harga', $validated) && $validated['total_harga'] !== null) {
            $totalHarga = (int) $validated['total_harga'];
        } else {
            $totalHarga = match ($tipeSewa) {
                'harian' => (int) round(($monthlyPrice / 30) * $durasi),
                'mingguan' => (int) round(($monthlyPrice / 4) * $durasi),
                default => $monthlyPrice * $durasi,
            };
        }

        $booking = Booking::create([
            'user_id' => $user?->id,
            'kost_id' => $kost->id,
            'tanggal_masuk' => $tanggalMasuk->toDateString(),
            'tipe_sewa' => $tipeSewa,
            'durasi' => $durasi,
            'durasi_bulan' => $durasiBulan,
            'total_harga' => $totalHarga,
            'status' => 'menunggu_bayar',
            'batas_bayar' => now()->addHours(24),
            'metode_pembayaran' => $validated['metode_pembayaran'] ?? null,
            'bukti_bayar' => null,
            'tenant_name' => $validated['tenant_name'] ?? $user?->name ?? 'Penyewa',
            'tenant_email' => $validated['tenant_email'] ?? $user?->email,
            'tenant_phone' => $validated['tenant_phone'] ?? $user?->phone,
            'room_number' => $validated['room_number'] ?? 'AUTO',
            'start_date' => $tanggalMasuk->toDateString(),
            'end_date' => $endDate->toDateString(),
            'monthly_price' => $monthlyPrice,
        ]);

        if ($kost->available_rooms > 0) {
            $kost->decrement('available_rooms');
        }

        $satuan = match ($tipeSewa) {
            'harian' => 'hari',
            'mingguan' => 'minggu',
            default => 'bulan',
        };

        AppNotification::create([
            'user_id' => $kost->user_id,
            'title' => 'Booking Baru Masuk',
            'body' => "{$booking->tenant_name} mengajukan booking {$kost->name} selama {$durasi} {$satuan}.",
            'type' => 'booking',
        ]);

        $booking->load('kost:id,name,address,city,type,price_per_month,image_url,latitude,longitude');

        return response()->json([
            'status' => true,
            'message' => 'Booking berhasil dibuat. Silakan selesaikan pembayaran sebelum batas waktu.',
            'data' => $this->formatBooking($booking),
        ], 201);
    }

    public function pay(Request $request, int $id): JsonResponse
    {
        $booking = Booking::with('kost:id,user_id,name,address,city,type,price_per_month,image_url,latitude,longitude')
            ->findOrFail($id);

        if ($booking->user_id !== $request->user()->id) {
            return response()->json([
                'status' => false,
                'message' => 'Anda tidak memiliki izin untuk membayar booking ini.',
            ], 403);
        }

        if ($booking->status !== 'menunggu_bayar') {
            return response()->json([
                'status' => false,
                'message' => 'Booking tidak dalam status menunggu pembayaran.',
            ], 422);
        }

        $validated = $request->validate([
            'metode_pembayaran' => ['required', 'string', 'max:100'],
            'bukti_bayar' => ['nullable'],
        ]);

        $buktiBayarPath = $booking->bukti_bayar;
        if ($request->hasFile('bukti_bayar')) {
            $request->validate([
                'bukti_bayar' => ['file', 'image', 'max:5120'],
            ]);
            $buktiBayarPath = $request->file('bukti_bayar')->store('bukti_bayar', 'public');
        } elseif ($request->filled('bukti_bayar') && is_string($request->input('bukti_bayar'))) {
            $buktiBayarPath = $request->string('bukti_bayar')->toString();
        }

        $booking->update([
            'status' => 'lunas',
            'metode_pembayaran' => $validated['metode_pembayaran'],
            'bukti_bayar' => $buktiBayarPath,
        ]);

        Transaction::firstOrCreate(
            ['booking_id' => $booking->id],
            [
                'order_id' => 'AYOKOST-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4)),
                'amount' => (int) ($booking->total_harga ?: $booking->monthly_price ?: 0),
                'payment_method' => $validated['metode_pembayaran'],
                'status' => 'paid',
                'paid_at' => now(),
            ]
        );

        if (! Transaction::where('booking_id', $booking->id)->exists()) {
            Transaction::create([
                'booking_id' => $booking->id,
                'order_id' => 'AYK-' . $booking->id . '-' . now()->format('YmdHis'),
                'amount' => (int) ($booking->total_harga ?? $booking->monthly_price ?? 0),
                'payment_method' => $validated['metode_pembayaran'],
                'status' => 'paid',
                'paid_at' => now(),
            ]);
        }

        if ($booking->kost?->user_id) {
            AppNotification::create([
                'user_id' => $booking->kost->user_id,
                'title' => 'Pembayaran Booking Diterima',
                'body' => "Booking #{$booking->id} ({$booking->kost->name}) telah dibayar via {$booking->metode_pembayaran}.",
                'type' => 'payment',
            ]);
        }

        return response()->json([
            'status' => true,
            'message' => 'Pembayaran berhasil dikonfirmasi.',
            'data' => $this->formatBooking($booking->fresh()->load('kost:id,name,address,city,type,price_per_month,image_url,latitude,longitude')),
        ]);
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $booking = Booking::with('kost:id,user_id,name,address,city,type,price_per_month,image_url,latitude,longitude')
            ->findOrFail($id);

        if ($booking->user_id !== $request->user()->id) {
            return response()->json([
                'status' => false,
                'message' => 'Anda tidak memiliki izin untuk membatalkan booking ini.',
            ], 403);
        }

        if ($booking->status !== 'menunggu_bayar') {
            return response()->json([
                'status' => false,
                'message' => 'Hanya booking dengan status menunggu pembayaran yang dapat dibatalkan.',
            ], 422);
        }

        $booking->update([
            'status' => 'dibatalkan',
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Booking berhasil dibatalkan.',
            'data' => $this->formatBooking($booking->fresh()->load('kost:id,name,address,city,type,price_per_month,image_url,latitude,longitude')),
        ]);
    }

    public function show(Booking $booking): JsonResponse
    {
        $booking->load(['kost:id,name,address,city,type,price_per_month,image_url,latitude,longitude', 'transactions', 'shippingOrders']);

        return response()->json([
            'status' => true,
            'data' => $this->formatBooking($booking),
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
            'status' => ['sometimes', 'in:menunggu_bayar,lunas,selesai,dibatalkan,pending,active,completed,cancelled'],
        ]);

        $booking->update($validated);

        return response()->json([
            'status' => true,
            'message' => 'Data booking berhasil diperbarui',
            'data' => $this->formatBooking($booking->load('kost:id,name,address,city,type,price_per_month,image_url,latitude,longitude')),
        ]);
    }

    public function destroy(Booking $booking): JsonResponse
    {
        $booking->delete();

        return response()->json([
            'status' => true,
            'message' => 'Data booking berhasil dihapus',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatBooking(Booking $booking): array
    {
        $kost = $booking->kost;

        return [
            'id' => $booking->id,
            'user_id' => $booking->user_id,
            'kost_id' => $booking->kost_id,
            'tanggal_masuk' => $booking->tanggal_masuk?->toDateString() ?? $booking->start_date?->toDateString(),
            'tanggal_keluar' => $booking->end_date?->toDateString(),
            'start_date' => $booking->start_date?->toDateString() ?? $booking->tanggal_masuk?->toDateString(),
            'end_date' => $booking->end_date?->toDateString(),
            'tipe_sewa' => $booking->tipe_sewa ?? 'bulanan',
            'durasi' => (int) ($booking->durasi ?? $booking->durasi_bulan ?? 1),
            'durasi_bulan' => (int) ($booking->durasi_bulan ?? 1),
            'total_harga' => (int) ($booking->total_harga ?? $booking->monthly_price ?? 0),
            'status' => $booking->status,
            'batas_bayar' => $booking->batas_bayar?->toISOString(),
            'metode_pembayaran' => $booking->metode_pembayaran,
            'bukti_bayar' => $booking->bukti_bayar,
            'tenant_name' => $booking->tenant_name,
            'tenant_phone' => $booking->tenant_phone,
            'transactions' => $booking->relationLoaded('transactions')
                ? $booking->transactions->map(fn ($t) => [
                    'id' => $t->id,
                    'order_id' => $t->order_id,
                    'amount' => (int) $t->amount,
                    'payment_method' => $t->payment_method,
                    'status' => $t->status,
                    'paid_at' => $t->paid_at?->toISOString(),
                ])->values()
                : [],
            'created_at' => $booking->created_at?->toISOString(),
            'updated_at' => $booking->updated_at?->toISOString(),
            'kost' => $kost ? [
                'id' => $kost->id,
                'name' => $kost->name,
                'nama' => $kost->name,
                'address' => $kost->address,
                'alamat' => $kost->address,
                'city' => $kost->city,
                'type' => $kost->type,
                'tipe' => $kost->type,
                'price_per_month' => (int) $kost->price_per_month,
                'harga' => (int) $kost->price_per_month,
                'image_url' => $kost->image_url,
                'foto' => $kost->image_url,
            ] : null,
        ];
    }
}
