<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    public function index(): JsonResponse
    {
        $transactions = Transaction::with('booking.kost:id,name')
            ->latest()
            ->get();

        $totalPaid = Transaction::where('status', 'paid')->sum('amount');
        $totalPending = Transaction::where('status', 'pending')->sum('amount');

        return response()->json([
            'status' => true,
            'summary' => [
                'total_paid' => (int) $totalPaid,
                'total_pending' => (int) $totalPending,
            ],
            'data' => $transactions,
        ]);
    }

    public function create(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'booking_id' => ['required', 'exists:bookings,id'],
            'amount' => ['nullable', 'integer', 'min:1000'],
        ]);

        $booking = Booking::with('kost')->findOrFail($validated['booking_id']);
        $amount = $validated['amount'] ?? $booking->monthly_price;
        $orderId = 'AYOKOST-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4));

        $serverKey = env('MIDTRANS_SERVER_KEY');
        $isProduction = filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN);
        $snapToken = null;
        $paymentUrl = null;
        $mode = 'sandbox_simulation';

        if (! empty($serverKey)) {
            $midtransUrl = $isProduction
                ? 'https://app.midtrans.com/snap/v1/transactions'
                : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout(15)
                ->post($midtransUrl, [
                    ...match ($request->input('method')) {
                        'QRIS' => ['enabled_payments' => ['other_qris']],
                        'Transfer Bank' => ['enabled_payments' => ['bca_va', 'bni_va', 'bri_va', 'echannel']],
                        'Kartu Debit/Kredit' => ['enabled_payments' => ['credit_card']],
                        default => [],
                    },
                    'transaction_details' => [
                        'order_id' => $orderId,
                        'gross_amount' => (int) $amount,
                    ],
                    'customer_details' => [
                        'first_name' => $booking->tenant_name,
                        'email' => $booking->tenant_email ?? 'penyewa@ayokost.com',
                        'phone' => $booking->tenant_phone ?? '081200000000',
                    ],
                    'item_details' => [[
                        'id' => 'KOST-' . $booking->kost_id,
                        'price' => (int) $amount,
                        'quantity' => 1,
                        'name' => Str::limit("Sewa {$booking->kost->name} ({$booking->room_number})", 50),
                    ]],
                ]);

            if ($response->successful()) {
                $snapToken = $response->json('token');
                $paymentUrl = $response->json('redirect_url');
                $mode = $isProduction ? 'midtrans_production' : 'midtrans_sandbox';
            }
        }

        if (! $snapToken) {
            $snapToken = 'SIM-SNAP-' . Str::random(16);
            $paymentUrl = url("/api/payments/{$orderId}/simulate-pay");
        }

        $transaction = Transaction::create([
            'booking_id' => $booking->id,
            'order_id' => $orderId,
            'amount' => $amount,
            'payment_method' => 'midtrans_snap',
            'status' => 'pending',
            'snap_token' => $snapToken,
            'payment_url' => $paymentUrl,
        ]);

        return response()->json([
            'status' => true,
            'mode' => $mode,
            'message' => 'Transaksi pembayaran otomatis berhasil dibuat',
            'data' => $transaction->load('booking.kost:id,name'),
        ], 201);
    }

    public function webhook(Request $request): JsonResponse
    {
        $expected = hash('sha512', $request->input('order_id') . $request->input('status_code')
            . $request->input('gross_amount') . env('MIDTRANS_SERVER_KEY'));
        abort_unless(hash_equals($expected, (string) $request->input('signature_key')), 403);
        $orderId = $request->input('order_id');
        $transactionStatus = $request->input('transaction_status');
        $paymentType = $request->input('payment_type', 'midtrans');

        $transaction = Transaction::with('booking.kost')->where('order_id', $orderId)->first();

        if (! $transaction) {
            return response()->json(['status' => false, 'message' => 'Order tidak ditemukan'], 404);
        }

        $newStatus = match ($transactionStatus) {
            'capture', 'settlement' => 'paid',
            'pending' => 'pending',
            'expire' => 'expired',
            default => 'failed',
        };

        $transaction->update([
            'status' => $newStatus,
            'payment_method' => 'midtrans_' . $paymentType,
            'paid_at' => $newStatus === 'paid' ? now() : $transaction->paid_at,
        ]);

        if ($newStatus === 'paid' && $transaction->booking) {
            $transaction->booking->update(['status' => 'active']);
            AppNotification::create([
                'user_id' => $transaction->booking->kost?->user_id,
                'title' => 'Pembayaran Otomatis Berhasil',
                'body' => "Pembayaran {$transaction->order_id} sebesar Rp " . number_format($transaction->amount, 0, ',', '.') . ' telah lunas.',
                'type' => 'payment',
            ]);
        }

        return response()->json([
            'status' => true,
            'message' => 'Webhook Midtrans diproses',
            'data' => $transaction,
        ]);
    }

    public function simulatePay(string $orderId): JsonResponse
    {
        $transaction = Transaction::with('booking.kost')->where('order_id', $orderId)->firstOrFail();

        $transaction->update([
            'status' => 'paid',
            'payment_method' => 'midtrans_sandbox_qris',
            'paid_at' => now(),
        ]);

        if ($transaction->booking) {
            $transaction->booking->update(['status' => 'active']);
            AppNotification::create([
                'user_id' => $transaction->booking->kost?->user_id,
                'title' => 'Pembayaran Lunas (Sandbox)',
                'body' => "Pembayaran {$transaction->order_id} dari {$transaction->booking->tenant_name} berhasil dibayar.",
                'type' => 'payment',
            ]);
        }

        return response()->json([
            'status' => true,
            'message' => 'Simulasi pembayaran berhasil, status otomatis menjadi PAID',
            'data' => $transaction,
        ]);
    }
}
