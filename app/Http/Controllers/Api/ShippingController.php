<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ShippingOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class ShippingController extends Controller
{
    public function cities(): JsonResponse
    {
        $apiKey = env('RAJAONGKIR_API_KEY');
        $baseUrl = rtrim(env('RAJAONGKIR_BASE_URL', 'https://api.rajaongkir.com/starter'), '/');

        if (! empty($apiKey)) {
            $response = Http::withHeaders(['key' => $apiKey])
                ->timeout(15)
                ->get("{$baseUrl}/city");

            if ($response->successful()) {
                return response()->json([
                    'status' => true,
                    'source' => 'rajaongkir_live',
                    'data' => $response->json('rajaongkir.results', []),
                ]);
            }
        }

        $fallbackCities = [
            ['city_id' => '350', 'city_name' => 'Pekanbaru', 'province' => 'Riau', 'type' => 'Kota'],
            ['city_id' => '318', 'city_name' => 'Padang', 'province' => 'Sumatera Barat', 'type' => 'Kota'],
            ['city_id' => '278', 'city_name' => 'Medan', 'province' => 'Sumatera Utara', 'type' => 'Kota'],
            ['city_id' => '152', 'city_name' => 'Jakarta Pusat', 'province' => 'DKI Jakarta', 'type' => 'Kota'],
            ['city_id' => '23', 'city_name' => 'Bandung', 'province' => 'Jawa Barat', 'type' => 'Kota'],
            ['city_id' => '501', 'city_name' => 'Yogyakarta', 'province' => 'DI Yogyakarta', 'type' => 'Kota'],
            ['city_id' => '444', 'city_name' => 'Surabaya', 'province' => 'Jawa Timur', 'type' => 'Kota'],
        ];

        return response()->json([
            'status' => true,
            'source' => 'fallback_simulation',
            'data' => $fallbackCities,
        ]);
    }

    public function calculateCost(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'origin' => ['required', 'string'],
            'destination' => ['required', 'string'],
            'weight' => ['required', 'integer', 'min:100'],
            'courier' => ['required', 'in:jne,pos,tiki'],
        ]);

        $apiKey = env('RAJAONGKIR_API_KEY');
        $baseUrl = rtrim(env('RAJAONGKIR_BASE_URL', 'https://api.rajaongkir.com/starter'), '/');

        if (! empty($apiKey)) {
            $response = Http::withHeaders(['key' => $apiKey])
                ->asForm()
                ->timeout(15)
                ->post("{$baseUrl}/cost", $validated);

            if ($response->successful()) {
                return response()->json([
                    'status' => true,
                    'source' => 'rajaongkir_live',
                    'data' => $response->json('rajaongkir.results', []),
                ]);
            }
        }

        $kg = max(1, (int) ceil($validated['weight'] / 1000));
        $baseRate = match ($validated['courier']) {
            'jne' => 18000,
            'pos' => 15000,
            'tiki' => 17000,
        };

        return response()->json([
            'status' => true,
            'source' => 'fallback_simulation',
            'data' => [[
                'code' => $validated['courier'],
                'name' => strtoupper($validated['courier']) . ' Express',
                'costs' => [
                    [
                        'service' => 'REG',
                        'description' => 'Layanan Reguler',
                        'cost' => [['value' => $baseRate * $kg, 'etd' => '2-3 hari']],
                    ],
                    [
                        'service' => 'YES',
                        'description' => 'Yakin Esok Sampai',
                        'cost' => [['value' => ($baseRate + 12000) * $kg, 'etd' => '1 hari']],
                    ],
                ],
            ]],
        ]);
    }

    public function orders(): JsonResponse
    {
        return response()->json([
            'status' => true,
            'data' => ShippingOrder::with('booking.kost:id,name')->latest()->get(),
        ]);
    }

    public function storeOrder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'booking_id' => ['nullable', 'exists:bookings,id'],
            'sender_name' => ['required', 'string', 'max:255'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'item_description' => ['nullable', 'string', 'max:255'],
            'origin_city' => ['required', 'string', 'max:100'],
            'destination_city' => ['required', 'string', 'max:100'],
            'courier' => ['required', 'string', 'max:30'],
            'service' => ['nullable', 'string', 'max:50'],
            'weight_gram' => ['required', 'integer', 'min:100'],
            'cost' => ['required', 'integer', 'min:0'],
            'etd' => ['nullable', 'string', 'max:50'],
        ]);

        $order = ShippingOrder::create([
            ...$validated,
            'item_description' => $validated['item_description'] ?? 'Kunci & Dokumen Kost',
            'service' => $validated['service'] ?? 'REG',
            'tracking_number' => strtoupper($validated['courier']) . '-AYK-' . now()->format('Ymd') . strtoupper(Str::random(4)),
            'status' => 'created',
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Pengiriman ekspedisi berhasil dibuat',
            'data' => $order,
        ], 201);
    }
}
