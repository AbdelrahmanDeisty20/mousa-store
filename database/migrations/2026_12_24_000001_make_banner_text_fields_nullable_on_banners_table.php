<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('banners')) {
            return;
        }

        Schema::table('banners', function (Blueprint $table) {
            if (Schema::hasColumn('banners', 'title_ar')) {
                $table->string('title_ar')->nullable()->change();
            }
            if (Schema::hasColumn('banners', 'title_en')) {
                $table->string('title_en')->nullable()->change();
            }
            if (Schema::hasColumn('banners', 'short_desc_ar')) {
                $table->string('short_desc_ar')->nullable()->change();
            }
            if (Schema::hasColumn('banners', 'short_desc_en')) {
                $table->string('short_desc_en')->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('banners')) {
            return;
        }

        Schema::table('banners', function (Blueprint $table) {
            if (Schema::hasColumn('banners', 'title_ar')) {
                $table->string('title_ar')->nullable(false)->change();
            }
            if (Schema::hasColumn('banners', 'title_en')) {
                $table->string('title_en')->nullable(false)->change();
            }
            if (Schema::hasColumn('banners', 'short_desc_ar')) {
                $table->string('short_desc_ar')->nullable(false)->change();
            }
            if (Schema::hasColumn('banners', 'short_desc_en')) {
                $table->string('short_desc_en')->nullable(false)->change();
            }
        });
    }
};
