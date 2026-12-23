<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('carts')) {
            Schema::table('carts', function (Blueprint $table) {
                if (Schema::hasColumn('carts', 'user_id')) {
                    $table->unsignedBigInteger('user_id')->nullable()->change();
                }

                if (! Schema::hasColumn('carts', 'guest_token')) {
                    $table->string('guest_token', 120)->nullable()->index()->after('user_id');
                }
            });
        }

        if (Schema::hasTable('orders') && ! Schema::hasColumn('orders', 'guest_token')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('guest_token', 120)->nullable()->index()->after('user_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'guest_token')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('guest_token');
            });
        }

        if (Schema::hasTable('carts') && Schema::hasColumn('carts', 'guest_token')) {
            Schema::table('carts', function (Blueprint $table) {
                $table->dropColumn('guest_token');
            });
        }
    }
};
