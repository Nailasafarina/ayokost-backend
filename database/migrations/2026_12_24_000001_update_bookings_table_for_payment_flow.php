<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (! Schema::hasColumn('bookings', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete();
            }

            if (! Schema::hasColumn('bookings', 'tanggal_masuk')) {
                $table->date('tanggal_masuk')->nullable()->after('kost_id');
            }

            if (! Schema::hasColumn('bookings', 'durasi_bulan')) {
                $table->unsignedInteger('durasi_bulan')->default(1)->after('tanggal_masuk');
            }

            if (! Schema::hasColumn('bookings', 'total_harga')) {
                $table->unsignedBigInteger('total_harga')->default(0)->after('durasi_bulan');
            }

            $table->string('status', 30)->default('menunggu_bayar')->change();

            if (! Schema::hasColumn('bookings', 'batas_bayar')) {
                $table->dateTime('batas_bayar')->nullable()->after('status');
            }

            if (! Schema::hasColumn('bookings', 'metode_pembayaran')) {
                $table->string('metode_pembayaran')->nullable()->after('batas_bayar');
            }

            if (! Schema::hasColumn('bookings', 'bukti_bayar')) {
                $table->string('bukti_bayar')->nullable()->after('metode_pembayaran');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (Schema::hasColumn('bookings', 'user_id')) {
                $table->dropConstrainedForeignId('user_id');
            }

            $columns = [
                'tanggal_masuk',
                'durasi_bulan',
                'total_harga',
                'batas_bayar',
                'metode_pembayaran',
                'bukti_bayar',
            ];

            $existing = array_filter($columns, fn (string $col) => Schema::hasColumn('bookings', $col));
            if (! empty($existing)) {
                $table->dropColumn($existing);
            }
        });
    }
};
