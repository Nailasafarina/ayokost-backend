<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kost_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('komentar')->nullable();
            $table->json('tags')->nullable();
            $table->timestamps();

            $table->unique(['kost_id', 'user_id']);
        });

        Schema::table('kosts', function (Blueprint $table) {
            if (! Schema::hasColumn('kosts', 'rating')) {
                $table->decimal('rating', 3, 2)->default(0)->after('status');
            }
            if (! Schema::hasColumn('kosts', 'total_reviews')) {
                $table->unsignedInteger('total_reviews')->default(0)->after('rating');
            }
        });
    }

    public function down(): void
    {
        Schema::table('kosts', function (Blueprint $table) {
            $columns = array_filter(
                ['rating', 'total_reviews'],
                fn (string $column) => Schema::hasColumn('kosts', $column)
            );

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });

        Schema::dropIfExists('reviews');
    }
};
