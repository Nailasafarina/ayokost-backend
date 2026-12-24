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
    private function regionalCities(): array
    {
        return [
            // Lokal Lhokseumawe & Aceh Utara (prioritas di urutan atas)
            ['city_id' => 'lsm_blang_pulo', 'city_name' => 'Blang Pulo (Lhokseumawe)', 'province' => 'Aceh (Lokal Lhokseumawe)', 'type' => 'Kecamatan', 'zone' => 'local'],
            ['city_id' => 'lsm_padang_sakti', 'city_name' => 'Padang Sakti (Lhokseumawe)', 'province' => 'Aceh (Lokal Lhokseumawe)', 'type' => 'Kecamatan', 'zone' => 'local'],
            ['city_id' => 'lsm_batuphat', 'city_name' => 'Batuphat (Lhokseumawe)', 'province' => 'Aceh (Lokal Lhokseumawe)', 'type' => 'Kecamatan', 'zone' => 'local'],
            ['city_id' => 'lsm_muara_dua', 'city_name' => 'Muara Dua (Lhokseumawe)', 'province' => 'Aceh (Lokal Lhokseumawe)', 'type' => 'Kecamatan', 'zone' => 'local'],
            ['city_id' => 'lsm_banda_sakti', 'city_name' => 'Banda Sakti / Pusat Kota Lhokseumawe', 'province' => 'Aceh (Lokal Lhokseumawe)', 'type' => 'Kota', 'zone' => 'local'],
            ['city_id' => 'lsm_meuria_paloh', 'city_name' => 'Meuria Paloh (Lhokseumawe)', 'province' => 'Aceh (Lokal Lhokseumawe)', 'type' => 'Kecamatan', 'zone' => 'local'],
            ['city_id' => 'acut_krueng_geukueh', 'city_name' => 'Krueng Geukueh (Aceh Utara)', 'province' => 'Aceh (Lokal Aceh Utara)', 'type' => 'Kecamatan', 'zone' => 'local'],
            ['city_id' => 'acut_reuleut', 'city_name' => 'Reuleut / Muara Batu (Aceh Utara)', 'province' => 'Aceh (Lokal Aceh Utara)', 'type' => 'Kecamatan', 'zone' => 'local'],
            ['city_id' => 'acut_lhoksukon', 'city_name' => 'Lhoksukon (Aceh Utara)', 'province' => 'Aceh (Lokal Aceh Utara)', 'type' => 'Kabupaten', 'zone' => 'local'],

            // Kota Aceh lainnya
            ['city_id' => 'aceh_bireuen', 'city_name' => 'Bireuen', 'province' => 'Aceh', 'type' => 'Kabupaten', 'zone' => 'aceh'],
            ['city_id' => 'aceh_sigli', 'city_name' => 'Sigli (Pidie)', 'province' => 'Aceh', 'type' => 'Kabupaten', 'zone' => 'aceh'],
            ['city_id' => 'aceh_banda_aceh', 'city_name' => 'Banda Aceh', 'province' => 'Aceh', 'type' => 'Kota', 'zone' => 'aceh'],
            ['city_id' => 'aceh_langsa', 'city_name' => 'Langsa', 'province' => 'Aceh', 'type' => 'Kota', 'zone' => 'aceh'],
            ['city_id' => 'aceh_takengon', 'city_name' => 'Takengon', 'province' => 'Aceh', 'type' => 'Kabupaten', 'zone' => 'aceh'],
            ['city_id' => 'aceh_meulaboh', 'city_name' => 'Meulaboh', 'province' => 'Aceh', 'type' => 'Kabupaten', 'zone' => 'aceh'],

            // Sumatera Utara
            ['city_id' => 'sumut_medan', 'city_name' => 'Medan', 'province' => 'Sumatera Utara', 'type' => 'Kota', 'zone' => 'sumut'],
            ['city_id' => 'sumut_pematangsiantar', 'city_name' => 'Pematangsiantar', 'province' => 'Sumatera Utara', 'type' => 'Kota', 'zone' => 'sumut'],
        ];
    }

    private function resolveZone(string $cityId): string
    {
        foreach ($this->regionalCities() as $city) {
            if ($city['city_id'] === $cityId || strcasecmp($city['city_name'], $cityId) === 0) {
                return $city['zone'];
            }
        }

        return 'aceh';
    }

    public function cities(): JsonResponse
    {
        return response()->json([
            'status' => true,
            'source' => 'ayokost_aceh_sumut',
            'data' => $this->regionalCities(),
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

        $originZone = $this->resolveZone($validated['origin']);
        $destZone = $this->resolveZone($validated['destination']);
        $kg = max(1, (int) ceil($validated['weight'] / 1000));

        if ($originZone === 'local' && $destZone === 'local') {
            $routeType = 'local_lhokseumawe_aceh_utara';
            $baseRate = match ($validated['courier']) {
                'jne' => 10000,
                'pos' => 8000,
                'tiki' => 9500,
            };
            $expressAdd = 5000;
            $regDesc = 'Layanan Reguler Lokal (Lhokseumawe & Aceh Utara)';
            $regEtd = '1 hari';
            $yesDesc = 'Same Day / Kilat Lokal';
            $yesEtd = 'Hari ini (Same Day)';
        } elseif ($originZone === 'sumut' && $destZone === 'sumut') {
            $routeType = 'antar_kota_sumut';
            $baseRate = match ($validated['courier']) {
                'jne' => 16000,
                'pos' => 13000,
                'tiki' => 15000,
            };
            $expressAdd = 9000;
            $regDesc = 'Layanan Reguler Sumatera Utara';
            $regEtd = '1-2 hari';
            $yesDesc = 'Yakin Esok Sampai';
            $yesEtd = '1 hari';
        } elseif ($originZone === 'sumut' || $destZone === 'sumut') {
            $routeType = 'antar_provinsi_aceh_sumut';
            $baseRate = match ($validated['courier']) {
                'jne' => 26000,
                'pos' => 22000,
                'tiki' => 25000,
            };
            $expressAdd = 14000;
            $regDesc = 'Layanan Reguler Antar Provinsi';
            $regEtd = '2-4 hari';
            $yesDesc = 'Layanan Kilat Antar Provinsi';
            $yesEtd = '1-2 hari';
        } else {
            $routeType = 'antar_kota_aceh';
            $baseRate = match ($validated['courier']) {
                'jne' => 18000,
                'pos' => 15000,
                'tiki' => 17000,
            };
            $expressAdd = 10000;
            $regDesc = 'Layanan Reguler Antar Kota Aceh';
            $regEtd = '1-2 hari';
            $yesDesc = 'Yakin Esok Sampai';
            $yesEtd = '1 hari';
        }

        return response()->json([
            'status' => true,
            'source' => 'ayokost_aceh_sumut',
            'route_type' => $routeType,
            'data' => [[
                'code' => $validated['courier'],
                'name' => strtoupper($validated['courier']) . ' Express',
                'costs' => [
                    [
                        'service' => 'REG',
                        'description' => $regDesc,
                        'cost' => [['value' => $baseRate * $kg, 'etd' => $regEtd]],
                    ],
                    [
                        'service' => 'YES',
                        'description' => $yesDesc,
                        'cost' => [['value' => ($baseRate + $expressAdd) * $kg, 'etd' => $yesEtd]],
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
