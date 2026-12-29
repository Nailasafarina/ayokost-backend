<?php

namespace Database\Seeders;

use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\ChatMessage;
use App\Models\Kost;
use App\Models\Review;
use App\Models\ShippingOrder;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@ayokost.com'],
            [
                'name' => 'Admin AyoKost',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'phone' => '081200000001',
            ]
        );

        $hakim = User::updateOrCreate(
            ['email' => 'hakim@ayokost.com'],
            [
                'name' => 'Hakim',
                'password' => Hash::make('password123'),
                'role' => 'pemilik',
                'phone' => '081234567890',
            ]
        );

        User::updateOrCreate(
            ['email' => 'lidyawulan284@gmail.com'],
            [
                'name' => 'Lidya Wulan',
                'password' => Hash::make('password123'),
                'role' => 'pemilik',
                'phone' => '081211112222',
            ]
        );

        $mahogani = Kost::updateOrCreate(
            ['name' => 'Kost Mahogani', 'user_id' => $hakim->id],
            [
                'address' => 'Jl. Medan - Banda Aceh, Reuleut Tim., Kec. Muara Batu, Lhokseumawe',
                'city' => 'Lhokseumawe',
                'type' => 'Laki - Laki',
                'price_per_month' => 700000,
                'total_rooms' => 12,
                'available_rooms' => 3,
                'facilities' => 'AC, WiFi, Kamar Mandi Dalam, Parkir Motor, CCTV',
                'description' => 'Kost Laki - Laki nyaman dekat kampus dengan lingkungan aman dan bersih.',
                'latitude' => 5.2361000,
                'longitude' => 97.0637000,
                'status' => 'active',
            ]
        );

        $meranti = Kost::updateOrCreate(
            ['name' => 'Kost Meranti', 'user_id' => $hakim->id],
            [
                'address' => 'Jl. Darussalam No. 18, Lancang Garam, Kec. Banda Sakti, Lhokseumawe',
                'city' => 'Lhokseumawe',
                'type' => 'Perempuan',
                'price_per_month' => 700000,
                'total_rooms' => 10,
                'available_rooms' => 2,
                'facilities' => 'Kipas Angin, WiFi, Dapur Bersama, Parkir Luas',
                'description' => 'Kost Perempuan strategis di pusat kota dekat akses transportasi umum.',
                'latitude' => 5.1801000,
                'longitude' => 97.1507000,
                'status' => 'active',
            ]
        );

        $lidya = Booking::updateOrCreate(
            ['kost_id' => $mahogani->id, 'room_number' => 'Kamar 3'],
            [
                'tenant_name' => 'Lidya',
                'tenant_email' => 'lidya@mail.com',
                'tenant_phone' => '081211112222',
                'start_date' => '2026-09-29',
                'end_date' => '2026-10-28',
                'monthly_price' => 1200000,
                'status' => 'active',
            ]
        );

        $naila = Booking::updateOrCreate(
            ['kost_id' => $meranti->id, 'room_number' => 'Kamar 7'],
            [
                'tenant_name' => 'Naila',
                'tenant_email' => 'naila@mail.com',
                'tenant_phone' => '081233334444',
                'start_date' => '2026-09-27',
                'end_date' => '2026-10-26',
                'monthly_price' => 950000,
                'status' => 'active',
            ]
        );

        $ashwa = Booking::updateOrCreate(
            ['kost_id' => $meranti->id, 'room_number' => 'Kamar 5'],
            [
                'tenant_name' => 'Ashwa',
                'tenant_email' => 'ashwa@mail.com',
                'tenant_phone' => '081255556666',
                'start_date' => '2026-09-26',
                'end_date' => '2026-10-25',
                'monthly_price' => 950000,
                'status' => 'active',
            ]
        );

        Transaction::updateOrCreate(
            ['order_id' => 'AYOKOST-20260929-001'],
            [
                'booking_id' => $lidya->id,
                'amount' => 1200000,
                'payment_method' => 'midtrans_va_bca',
                'status' => 'paid',
                'paid_at' => now()->subDays(2),
            ]
        );

        Transaction::updateOrCreate(
            ['order_id' => 'AYOKOST-20260927-002'],
            [
                'booking_id' => $naila->id,
                'amount' => 950000,
                'payment_method' => 'midtrans_qris',
                'status' => 'paid',
                'paid_at' => now()->subDays(4),
            ]
        );

        Transaction::updateOrCreate(
            ['order_id' => 'AYOKOST-20260926-003'],
            [
                'booking_id' => $ashwa->id,
                'amount' => 950000,
                'payment_method' => 'midtrans_snap',
                'status' => 'pending',
            ]
        );

        ShippingOrder::updateOrCreate(
            ['tracking_number' => 'JNE-AYK-2026001'],
            [
                'booking_id' => $lidya->id,
                'sender_name' => 'Hakim (Pemilik)',
                'recipient_name' => 'Lidya',
                'item_description' => 'Kunci Cadangan & Kontrak Sewa Kost Mahogani',
                'origin_city' => 'Pekanbaru',
                'destination_city' => 'Padang',
                'courier' => 'jne',
                'service' => 'REG',
                'weight_gram' => 500,
                'cost' => 18000,
                'etd' => '2-3 hari',
                'status' => 'shipped',
            ]
        );

        AppNotification::firstOrCreate(
            ['user_id' => $hakim->id, 'title' => 'Pembayaran Masuk!'],
            [
                'body' => 'Lidya telah melunasi sewa Kamar 3 (Kost Mahogani) sebesar Rp 1.200.000.',
                'type' => 'payment',
                'is_read' => false,
            ]
        );

        AppNotification::firstOrCreate(
            ['user_id' => $hakim->id, 'title' => 'Penyewa Baru'],
            [
                'body' => 'Naila mendaftar di Kamar 7 (Kost Meranti).',
                'type' => 'booking',
                'is_read' => false,
            ]
        );

        if (Review::count() === 0) {
            Review::updateOrCreate(
                ['kost_id' => $mahogani->id, 'user_id' => $hakim->id],
                [
                    'tenant_name' => 'Luthfi Hakim',
                    'rating' => 5,
                    'komentar' => 'Kamar bersih dan pemilik ramah sekali.',
                    'owner_reply' => 'Terima kasih, semoga betah :)',
                    'replied_at' => now()->subDays(2),
                ]
            );

            Review::updateOrCreate(
                ['kost_id' => $meranti->id, 'user_id' => $admin->id],
                [
                    'tenant_name' => 'Fuad Hanif',
                    'rating' => 5,
                    'komentar' => 'Fasilitas lengkap dan harganya pun terjangkau.',
                ]
            );
        }

        if (ChatMessage::count() === 0) {
            ChatMessage::create([
                'tenant_name' => 'Lidya',
                'sender_role' => 'tenant',
                'message' => 'Halo Pak, apakah kamar di Kost Mahogani masih tersedia?',
            ]);
            ChatMessage::create([
                'tenant_name' => 'Lidya',
                'sender_role' => 'owner',
                'message' => 'Halo Lidya, masih tersedia 3 kamar. Silakan datang survey kapan saja.',
            ]);
            ChatMessage::create([
                'tenant_name' => 'Naila',
                'sender_role' => 'tenant',
                'message' => 'Terima kasih Pak, pembayaran bulan ini sudah saya transfer ya.',
            ]);
            ChatMessage::create([
                'tenant_name' => 'Ashwa',
                'sender_role' => 'tenant',
                'message' => 'Pak, izin tanya jam malam kost sampai jam berapa ya?',
            ]);
        }
    }
}
