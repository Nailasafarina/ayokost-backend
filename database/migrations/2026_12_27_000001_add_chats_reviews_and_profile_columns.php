<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'gender')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('gender', 30)->nullable()->after('phone');
            });
        }

        if (! Schema::hasColumn('users', 'address')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('address')->nullable()->after('gender');
            });
        }

        if (! Schema::hasColumn('kosts', 'category')) {
            Schema::table('kosts', function (Blueprint $table) {
                $table->string('category', 30)->default('Campur')->after('city');
            });
        }

        if (! Schema::hasTable('chat_messages')) {
            Schema::create('chat_messages', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_name')->index();
                $table->string('sender_role', 20)->default('owner'); // owner | tenant
                $table->text('message')->nullable();
                $table->unsignedInteger('voice_duration')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('reviews')) {
            Schema::table('reviews', function (Blueprint $table) {
                if (! Schema::hasColumn('reviews', 'tenant_name')) {
                    $table->string('tenant_name')->nullable()->after('user_id');
                }
                if (! Schema::hasColumn('reviews', 'owner_reply')) {
                    $table->text('owner_reply')->nullable()->after('komentar');
                }
                if (! Schema::hasColumn('reviews', 'replied_at')) {
                    $table->timestamp('replied_at')->nullable()->after('owner_reply');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('reviews')) {
            Schema::table('reviews', function (Blueprint $table) {
                $cols = array_filter(
                    ['tenant_name', 'owner_reply', 'replied_at'],
                    fn (string $c) => Schema::hasColumn('reviews', $c)
                );
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        Schema::dropIfExists('chat_messages');

        if (Schema::hasColumn('kosts', 'category')) {
            Schema::table('kosts', function (Blueprint $table) {
                $table->dropColumn('category');
            });
        }

        if (Schema::hasColumn('users', 'address')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('address');
            });
        }

        if (Schema::hasColumn('users', 'gender')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('gender');
            });
        }
    }
};
