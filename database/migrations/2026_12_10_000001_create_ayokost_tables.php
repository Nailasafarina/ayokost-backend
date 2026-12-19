<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('pemilik')->after('password');
            $table->string('phone')->nullable()->after('role');
            $table->string('firebase_uid')->nullable()->unique()->after('phone');
            $table->string('fcm_token')->nullable()->after('firebase_uid');
        });

        Schema::create('kosts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('address');
            $table->string('city')->default('Pekanbaru');
            $table->unsignedBigInteger('price_per_month');
            $table->unsignedInteger('total_rooms')->default(10);
            $table->unsignedInteger('available_rooms')->default(5);
            $table->text('facilities')->nullable();
            $table->text('description')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('image_url')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kost_id')->constrained()->cascadeOnDelete();
            $table->string('tenant_name');
            $table->string('tenant_email')->nullable();
            $table->string('tenant_phone')->nullable();
            $table->string('room_number');
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedBigInteger('monthly_price');
            $table->enum('status', ['pending', 'active', 'completed', 'cancelled'])->default('active');
            $table->timestamps();
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('order_id')->unique();
            $table->unsignedBigInteger('amount');
            $table->string('payment_method')->default('midtrans_snap');
            $table->enum('status', ['pending', 'paid', 'failed', 'expired'])->default('pending');
            $table->string('snap_token')->nullable();
            $table->string('payment_url')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('shipping_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sender_name');
            $table->string('recipient_name');
            $table->string('item_description')->default('Kunci & Dokumen Kost');
            $table->string('origin_city');
            $table->string('destination_city');
            $table->string('courier');
            $table->string('service')->default('REG');
            $table->unsignedInteger('weight_gram')->default(1000);
            $table->unsignedBigInteger('cost')->default(0);
            $table->string('etd')->nullable();
            $table->string('tracking_number')->nullable();
            $table->enum('status', ['created', 'shipped', 'delivered'])->default('created');
            $table->timestamps();
        });

        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('body');
            $table->string('type')->default('info');
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_notifications');
        Schema::dropIfExists('shipping_orders');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('kosts');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'phone', 'firebase_uid', 'fcm_token']);
        });
    }
};
