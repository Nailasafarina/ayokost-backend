<?php

namespace Database\Seeders;

use App\Models\Kost;
use App\Models\User;
use Illuminate\Database\Seeder;

class KostLhokseumaweSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::where('email', 'hakim@ayokost.com')->first()
            ?? User::whereIn('role', ['pemilik', 'admin'])->first()
            ?? User::first();

        if (! $owner) {
            $this->command?->warn('Tidak ada user pemilik/admin ditemukan. Jalankan DatabaseSeeder terlebih dahulu.');
            return;
        }

        $items = [
            [
                'legacy_name' => 'Kost Mahogani',
                'name' => 'Kos cowok unimal malikussaleh',
                'type' => 'Putra',
                'address' => 'Padang Sakti, Kec. Muara Satu, Kota Lhokseumawe, Aceh',
                'city' => 'Lhokseumawe',
                'price_per_month' => 700000,
                'total_rooms' => 12,
                'available_rooms' => 4,
                'facilities' => 'WiFi, Kamar Mandi Dalam, Parkir Motor, CCTV',
                'description' => 'Kos putra dekat Kampus Unimal Malikussaleh, lingkungan aman dan nyaman. Telp: 085277332762',
                'latitude' => 5.2175000,
                'longitude' => 97.0642000,
                'status' => 'active',
            ],
            [
                'legacy_name' => 'Kost Meranti',
                'name' => 'KOST UNIMAL (FATIN)',
                'type' => 'Campur',
                'address' => '634H+8MX, Padang Sakti, Kec. Muara Satu, Kota Lhokseumawe, Aceh 24353',
                'city' => 'Lhokseumawe',
                'price_per_month' => 750000,
                'total_rooms' => 10,
                'available_rooms' => 3,
                'facilities' => 'WiFi, AC/Kipas, Kamar Mandi Dalam, Parkir Luas',
                'description' => 'Kost campur strategis area Padang Sakti dekat Unimal. Telp: 082291658580',
                'latitude' => 5.2058000,
                'longitude' => 97.0792000,
                'status' => 'active',
            ],
            [
                'legacy_name' => null,
                'name' => 'Kos Putra Pak Jakfar Kampus Unimal',
                'type' => 'Putra',
                'address' => 'Lorong Seumatang, Padang Sakti, Kec. Muara Satu, Kota Lhokseumawe, Aceh 24355',
                'city' => 'Lhokseumawe',
                'price_per_month' => 600000,
                'total_rooms' => 14,
                'available_rooms' => 5,
                'facilities' => 'WiFi, Parkir Motor, Dapur Bersama, Air Bersih',
                'description' => 'Kos putra terjangkau di Lorong Seumatang dekat Kampus Unimal. Telp: 082364545010',
                'latitude' => 5.2162000,
                'longitude' => 97.0668000,
                'status' => 'active',
            ],
            [
                'legacy_name' => null,
                'name' => 'KOST PUTRI JAMILA 2',
                'type' => 'Putri',
                'address' => 'Jl. Tgk Chik Dipaloh, Meuria Paloh, Meuria, Kec. Muara Satu, Kota Lhokseumawe, Aceh 24355',
                'city' => 'Lhokseumawe',
                'price_per_month' => 700000,
                'total_rooms' => 10,
                'available_rooms' => 2,
                'facilities' => 'WiFi, Kamar Mandi Dalam, Dapur Bersama, Gerbang Aman',
                'description' => 'Kos putri aman dan bersih di Meuria Paloh, Muara Satu. Telp: 082276198267',
                'latitude' => 5.2041000,
                'longitude' => 97.0875000,
                'status' => 'active',
            ],
            [
                'legacy_name' => null,
                'name' => 'Kost H Idris',
                'type' => 'Campur',
                'address' => 'Blang Pulo, Kec. Muara Satu, Kota Lhokseumawe, Aceh',
                'city' => 'Lhokseumawe',
                'price_per_month' => 650000,
                'total_rooms' => 12,
                'available_rooms' => 4,
                'facilities' => 'WiFi, Parkir Motor, Ruang Tamu Bersama, Air Lancar',
                'description' => 'Kost nyaman di area Blang Pulo, Kec. Muara Satu, Kota Lhokseumawe.',
                'latitude' => 5.2112000,
                'longitude' => 97.0724000,
                'status' => 'active',
            ],
        ];

        foreach ($items as $item) {
            $legacyName = $item['legacy_name'];
            unset($item['legacy_name']);

            $existing = Kost::where('name', $item['name'])->first()
                ?? ($legacyName ? Kost::where('name', $legacyName)->first() : null);

            if ($existing) {
                $existing->update([
                    ...$item,
                    'user_id' => $existing->user_id ?: $owner->id,
                ]);
            } else {
                Kost::create([
                    ...$item,
                    'user_id' => $owner->id,
                ]);
            }
        }
    }
}
