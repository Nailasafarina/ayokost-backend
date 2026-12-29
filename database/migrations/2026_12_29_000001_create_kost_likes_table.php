<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kost_likes')) {
            Schema::create('kost_likes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('kost_id')->constrained()->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['user_id', 'kost_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kost_likes');
    }
};
