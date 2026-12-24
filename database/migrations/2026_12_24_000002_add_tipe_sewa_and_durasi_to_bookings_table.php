<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (! Schema::hasColumn('bookings', 'tipe_sewa')) {
                $table->string('tipe_sewa', 20)->default('bulanan')->after('tanggal_masuk');
            }

            if (! Schema::hasColumn('bookings', 'durasi')) {
                $table->unsignedInteger('durasi')->default(1)->after('tipe_sewa');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $columns = array_filter(
                ['tipe_sewa', 'durasi'],
                fn (string $col) => Schema::hasColumn('bookings', $col)
            );

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
