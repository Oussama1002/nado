<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('annonces', 'primary_media_id')) {
            Schema::table('annonces', function (Blueprint $table) {
                $table->unsignedBigInteger('primary_media_id')->nullable()->after('images');
                $table->index('primary_media_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('annonces', 'primary_media_id')) {
            Schema::table('annonces', function (Blueprint $table) {
                $table->dropIndex(['primary_media_id']);
                $table->dropColumn('primary_media_id');
            });
        }
    }
};
